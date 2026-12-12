<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ReportFlag;
use App\Notifications\ReportStatusNotification;
use App\Services\SmartMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReportFlagController extends Controller
{
    public function index(Request $request): View
    {
        $flags = ReportFlag::query()
            ->with(['report.user', 'report.category', 'reporter', 'reviewer'])
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('reason'), function ($query) use ($request): void {
                $query->where('reason', $request->string('reason')->toString());
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $openCount = ReportFlag::query()->where('status', ReportFlagStatus::OPEN->value)->count();

        return view('admin.flags.index', compact('flags', 'openCount'));
    }

    public function dismiss(Request $request, ReportFlag $flag): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $flag->load('report');
        $oldStatus = $flag->status instanceof ReportFlagStatus ? $flag->status->value : (string) $flag->status;

        $flag->status = ReportFlagStatus::DISMISSED;
        $flag->reviewed_by = $request->user()->id;
        $flag->review_notes = $validated['review_notes'] ?? 'Laporan telah diperiksa dan dinyatakan aman.';
        $flag->reviewed_at = now();
        $flag->save();

        ActivityLog::record($request->user(), 'admin.flag.dismissed', $flag, [
            'title' => $flag->report?->title ?? 'Laporan #'.$flag->report_id,
            'from' => $oldStatus,
            'to' => ReportFlagStatus::DISMISSED->value,
        ]);

        return back()->with('success', 'Laporan mencurigakan telah ditandai aman (diabaikan).');
    }

    public function resolve(Request $request, ReportFlag $flag, SmartMatchService $smartMatch): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', Rule::in(['reject', 'archive'])],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $action = $validated['action'] ?? 'reject';
        $note = $validated['review_notes'] ?? 'Laporan ditindak karena terindikasi mencurigakan atau melanggar ketentuan.';

        $flag->load(['report.user']);
        $report = $flag->report;

        DB::transaction(function () use ($request, $flag, $report, $action, $note): void {
            $oldStatus = $flag->status instanceof ReportFlagStatus ? $flag->status->value : (string) $flag->status;

            $flag->status = ReportFlagStatus::RESOLVED;
            $flag->reviewed_by = $request->user()->id;
            $flag->review_notes = $note;
            $flag->reviewed_at = now();
            $flag->save();

            if ($report) {
                ReportFlag::query()
                    ->where('report_id', $report->id)
                    ->where('id', '!=', $flag->id)
                    ->where('status', ReportFlagStatus::OPEN->value)
                    ->update([
                        'status' => ReportFlagStatus::RESOLVED->value,
                        'reviewed_by' => $request->user()->id,
                        'review_notes' => $note,
                        'reviewed_at' => now(),
                        'updated_at' => now(),
                    ]);

                $report->status = ReportStatus::REJECTED;
                $report->save();

                if ($action === 'archive' && ! $report->trashed()) {
                    $report->delete();
                }
            }

            ActivityLog::record($request->user(), 'admin.flag.resolved', $flag, [
                'title' => $report?->title ?? 'Laporan #'.$flag->report_id,
                'from' => $oldStatus,
                'to' => ReportFlagStatus::RESOLVED->value,
                'moderation_action' => $action,
            ]);
        });

        if ($report) {
            $smartMatch->expireForReport($report);
        }

        if ($report && $report->user) {
            $report->user->notify(new ReportStatusNotification($report, ReportStatus::REJECTED, $note));
        }

        $message = $action === 'archive'
            ? 'Laporan mencurigakan berhasil ditindak: laporan ditolak dan diarsipkan.'
            : 'Laporan mencurigakan berhasil ditindak: status laporan diubah menjadi ditolak.';

        return back()->with('success', $message);
    }
}
