<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Report;
use App\Notifications\ReportStatusNotification;
use App\Services\SmartMatchService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        $reports = Report::query()
            ->with(['category', 'user'])
            ->withCount(['flags as open_flags_count' => function ($query): void {
                $query->where('status', ReportFlagStatus::OPEN->value);
            }])
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->whereRaw('LOWER(type) = ?', [strtolower($request->string('type')->toString())]);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category_id', $request->integer('category'));
            })
            ->when($request->boolean('flagged'), function ($query): void {
                $query->whereHas('flags', function ($flagQuery): void {
                    $flagQuery->where('status', ReportFlagStatus::OPEN->value);
                });
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%'.$request->string('q')->toString().'%';
                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('title', 'like', $keyword)
                        ->orWhere('location_area', 'like', $keyword);
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.reports.index', compact('reports', 'categories'));
    }

    public function show(Report $report): View
    {
        $report->load([
            'category',
            'user',
            'claims' => function ($query) {
                $query->with(['claimant', 'reviewer'])->latest();
            },
            'flags' => function ($query) {
                $query->with(['reporter', 'reviewer'])->latest();
            },
        ]);

        $rawPrivate = DB::table('reports')
            ->where('id', $report->id)
            ->select(['private_location_details', 'private_identification_details'])
            ->first();

        $privateLocation = $this->readEncryptedOrPlain(
            fn () => $report->private_location_details,
            $rawPrivate?->private_location_details,
        );
        $privateIdentification = $this->readEncryptedOrPlain(
            fn () => $report->private_identification_details,
            $rawPrivate?->private_identification_details,
        );

        $rawClaimProofs = DB::table('claims')
            ->where('report_id', $report->id)
            ->pluck('ownership_proof', 'id');

        $decryptedClaimProofs = [];
        foreach ($report->claims as $claim) {
            $decryptedClaimProofs[$claim->id] = $this->readEncryptedOrPlain(
                fn () => $claim->ownership_proof,
                $rawClaimProofs[$claim->id] ?? null,
            );
        }

        return view('admin.reports.show', compact(
            'report',
            'privateLocation',
            'privateIdentification',
            'decryptedClaimProofs',
        ));
    }

    public function updateStatus(Request $request, Report $report, SmartMatchService $smartMatch): RedirectResponse
    {
        $allowedStatuses = array_map(fn (ReportStatus $status) => $status->value, ReportStatus::cases());

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($allowedStatuses)],
        ]);

        $oldStatus = $report->status instanceof ReportStatus ? $report->status->value : (string) $report->status;
        $newStatus = $validated['status'];

        $report->status = ReportStatus::from($newStatus);
        if ($newStatus === ReportStatus::PUBLISHED->value && is_null($report->published_at)) {
            $report->published_at = now();
        }
        $report->save();

        ActivityLog::record($request->user(), 'admin.report.status_updated', $report, [
            'title' => $report->title,
            'from' => $oldStatus,
            'to' => $newStatus,
        ]);

        if (
            $oldStatus !== $newStatus
            && in_array($newStatus, [ReportStatus::PUBLISHED->value, ReportStatus::REJECTED->value], true)
        ) {
            $report->loadMissing('user');
            if ($report->user) {
                $report->user->notify(new ReportStatusNotification($report, ReportStatus::from($newStatus)));
            }
        }

        if ($newStatus === ReportStatus::PUBLISHED->value) {
            $smartMatch->matchForReport($report);
        } elseif (in_array($newStatus, [ReportStatus::RESOLVED->value, ReportStatus::CLOSED->value, ReportStatus::REJECTED->value], true)) {
            $smartMatch->expireForReport($report);
        }

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function destroy(Request $request, Report $report, SmartMatchService $smartMatch): RedirectResponse
    {
        $title = $report->title;
        $smartMatch->expireForReport($report);
        $report->delete();

        ActivityLog::record($request->user(), 'admin.report.archived', $report, [
            'title' => $title,
        ]);

        return redirect()
            ->route('admin.reports.index')
            ->with('success', 'Laporan berhasil diarsipkan dari daftar aktif.');
    }

    private function readEncryptedOrPlain(callable $accessor, ?string $fallback): ?string
    {
        try {
            return $accessor();
        } catch (DecryptException) {
            return $fallback;
        }
    }
}
