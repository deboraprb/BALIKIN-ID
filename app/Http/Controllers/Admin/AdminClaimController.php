<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Claim;
use App\Notifications\ClaimCompletedNotification;
use App\Notifications\ClaimMatchedNotification;
use App\Services\SmartMatchService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminClaimController extends Controller
{
    public function index(Request $request): View
    {
        $claims = Claim::query()
            ->with(['report.category', 'report.user', 'claimant', 'reviewer'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                $type = strtolower($request->string('type')->toString());
                $query->whereHas('report', function ($reportQuery) use ($type) {
                    $reportQuery->whereRaw('LOWER(type) = ?', [$type]);
                });
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%'.$request->string('q')->toString().'%';
                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->whereHas('report', function ($reportQuery) use ($keyword) {
                        $reportQuery->where('title', 'like', $keyword)
                            ->orWhere('location_area', 'like', $keyword);
                    })->orWhereHas('claimant', function ($userQuery) use ($keyword) {
                        $userQuery->where('name', 'like', $keyword)
                            ->orWhere('email', 'like', $keyword);
                    });
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $rawProofs = DB::table('claims')
            ->whereIn('id', $claims->pluck('id'))
            ->pluck('ownership_proof', 'id');

        $decryptedProofs = [];
        foreach ($claims as $claim) {
            $decryptedProofs[$claim->id] = $this->readEncryptedOrPlain(
                fn () => $claim->ownership_proof,
                $rawProofs[$claim->id] ?? null,
            );
        }

        $pendingCount = Claim::query()->where('status', ClaimStatus::PENDING->value)->count();

        return view('admin.claims.index', compact('claims', 'decryptedProofs', 'pendingCount'));
    }

    public function show(Claim $claim): View
    {
        $claim->load(['report.category', 'report.user', 'claimant', 'reviewer']);

        $rawClaimProof = DB::table('claims')
            ->where('id', $claim->id)
            ->value('ownership_proof');

        $ownershipProof = $this->readEncryptedOrPlain(
            fn () => $claim->ownership_proof,
            $rawClaimProof,
        );

        $rawPrivate = $claim->report
            ? DB::table('reports')
                ->where('id', $claim->report->id)
                ->select(['private_location_details', 'private_identification_details'])
                ->first()
            : null;

        $privateLocation = $claim->report
            ? $this->readEncryptedOrPlain(
                fn () => $claim->report->private_location_details,
                $rawPrivate?->private_location_details,
            )
            : null;

        $privateIdentification = $claim->report
            ? $this->readEncryptedOrPlain(
                fn () => $claim->report->private_identification_details,
                $rawPrivate?->private_identification_details,
            )
            : null;

        return view('admin.claims.show', compact(
            'claim',
            'ownershipProof',
            'privateLocation',
            'privateIdentification',
        ));
    }

    public function approve(Request $request, Claim $claim, SmartMatchService $smartMatch): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $claim->load(['report.user', 'claimant']);
        $report = $claim->report;

        if (! $report) {
            return back()->withErrors([
                'claim' => 'Laporan barang terkait tidak ditemukan atau telah diarsipkan.',
            ]);
        }

        if ($claim->status === ClaimStatus::APPROVED || $claim->status === ClaimStatus::COMPLETED) {
            return back()->withErrors([
                'claim' => 'Klaim ini sudah disetujui sebelumnya.',
            ]);
        }

        if ($report->status === ReportStatus::RESOLVED || $report->status === ReportStatus::CLOSED) {
            return back()->withErrors([
                'claim' => 'Laporan barang terkait sudah berstatus selesai atau dikembalikan.',
            ]);
        }

        $oldClaimStatus = $claim->status instanceof ClaimStatus ? $claim->status->value : (string) $claim->status;

        DB::transaction(function () use ($request, $claim, $report, $validated, $oldClaimStatus): void {
            $claim->status = ClaimStatus::APPROVED;
            $claim->reviewed_by = $request->user()->id;
            $claim->review_notes = $validated['review_notes'] ?? 'Data kecocokan barang telah diverifikasi oleh admin.';
            $claim->reviewed_at = now();
            $claim->save();

            $report->status = ReportStatus::RESOLVED;
            $report->save();

            Claim::query()
                ->where('report_id', $report->id)
                ->where('id', '!=', $claim->id)
                ->whereIn('status', [ClaimStatus::PENDING->value, ClaimStatus::MORE_INFO_REQUESTED->value])
                ->update([
                    'status' => ClaimStatus::REJECTED->value,
                    'reviewed_by' => $request->user()->id,
                    'review_notes' => 'Klaim lain pada laporan ini telah disetujui dan dinyatakan cocok oleh admin.',
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);

            ActivityLog::record($request->user(), 'admin.claim.approved', $claim, [
                'title' => $report->title,
                'from' => $oldClaimStatus,
                'to' => ClaimStatus::APPROVED->value,
                'claimant' => $claim->claimant?->name,
            ]);
        });

        $claim->refresh();
        $claim->load(['report.user', 'claimant']);

        if ($claim->report) {
            $smartMatch->expireForReport($claim->report);
        }

        if ($claim->claimant) {
            $claim->claimant->notify(new ClaimMatchedNotification($claim, 'claimant'));
        }

        if ($claim->report?->user && $claim->report->user->id !== $claim->claimant?->id) {
            $claim->report->user->notify(new ClaimMatchedNotification($claim, 'reporter'));
        }

        return back()->with(
            'success',
            'Klaim berhasil disetujui. Status laporan diperbarui menjadi selesai/dikembalikan dan notifikasi telah dikirim ke pengklaim serta pembuat laporan.'
        );
    }

    public function reject(Request $request, Claim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $claim->load(['report', 'claimant']);

        if ($claim->status === ClaimStatus::APPROVED || $claim->status === ClaimStatus::COMPLETED) {
            return back()->withErrors([
                'claim' => 'Klaim yang sudah disetujui tidak dapat ditolak.',
            ]);
        }

        $oldClaimStatus = $claim->status instanceof ClaimStatus ? $claim->status->value : (string) $claim->status;

        $claim->status = ClaimStatus::REJECTED;
        $claim->reviewed_by = $request->user()->id;
        $claim->review_notes = $validated['review_notes'] ?? 'Bukti yang diajukan belum memenuhi kecocokan dengan data laporan.';
        $claim->reviewed_at = now();
        $claim->save();

        ActivityLog::record($request->user(), 'admin.claim.rejected', $claim, [
            'title' => $claim->report?->title ?? 'Laporan #'.$claim->report_id,
            'from' => $oldClaimStatus,
            'to' => ClaimStatus::REJECTED->value,
            'claimant' => $claim->claimant?->name,
        ]);

        return back()->with('success', 'Pengajuan klaim berhasil ditolak.');
    }

    public function complete(Request $request, Claim $claim): RedirectResponse
    {
        $claim->load(['report.user', 'claimant']);
        $report = $claim->report;

        if ($claim->status !== ClaimStatus::APPROVED) {
            return back()->withErrors([
                'claim' => 'Hanya klaim berstatus disetujui yang dapat ditandai selesai (Completed).',
            ]);
        }

        DB::transaction(function () use ($request, $claim, $report): void {
            $claim->status = ClaimStatus::COMPLETED;
            $claim->reviewed_by = $request->user()->id;
            $claim->reviewed_at = now();
            $claim->save();

            if ($report && $report->status !== ReportStatus::RESOLVED) {
                $report->status = ReportStatus::RESOLVED;
                $report->save();
            }

            ActivityLog::record($request->user(), 'admin.claim.completed', $claim, [
                'title' => $report?->title ?? 'Laporan #'.$claim->report_id,
                'from' => ClaimStatus::APPROVED->value,
                'to' => ClaimStatus::COMPLETED->value,
                'claimant' => $claim->claimant?->name,
            ]);
        });

        if ($claim->claimant) {
            $claim->claimant->notify(new ClaimCompletedNotification($claim));
        }

        if ($report?->user && (int) $report->user->id !== (int) $claim->claimant?->id) {
            $report->user->notify(new ClaimCompletedNotification($claim));
        }

        return back()->with('success', 'Status klaim diperbarui menjadi Selesai (Completed) dan notifikasi telah dikirim.');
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
