<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\Report;
use App\Notifications\ClaimCompletedNotification;
use App\Notifications\ClaimSubmittedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimController extends Controller
{
    public function store(Request $request, Report $report): RedirectResponse
    {
        $user = $request->user();

        if ($report->status !== ReportStatus::PUBLISHED) {
            return back()->withErrors([
                'claim' => 'Laporan ini sudah tidak aktif atau telah selesai diklaim.',
            ]);
        }

        if ($report->user_id === $user->id) {
            return back()->withErrors([
                'claim' => 'Anda tidak dapat mengajukan klaim pada laporan yang Anda buat sendiri.',
            ]);
        }

        $hasActiveClaim = Claim::query()
            ->where('report_id', $report->id)
            ->where('claimant_id', $user->id)
            ->whereIn('status', [
                ClaimStatus::PENDING->value,
                ClaimStatus::MORE_INFO_REQUESTED->value,
                ClaimStatus::APPROVED->value,
                ClaimStatus::COMPLETED->value,
            ])
            ->exists();

        if ($hasActiveClaim) {
            return back()->withErrors([
                'claim' => 'Anda sudah memiliki pengajuan klaim yang sedang diproses atau telah disetujui untuk laporan ini.',
            ]);
        }

        $validated = $request->validate([
            'ownership_proof' => ['required', 'string', 'max:2000'],
            'claimant_message' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('claim-evidences', 'public');
        }

        $claim = new Claim;
        $claim->report_id = $report->id;
        $claim->claimant_id = $user->id;
        $claim->status = ClaimStatus::PENDING;
        $claim->ownership_proof = $validated['ownership_proof'];
        $claim->claimant_message = $validated['claimant_message'] ?? null;
        $claim->evidence_path = $evidencePath;
        $claim->save();

        $claim->load(['report.user', 'claimant']);
        $user->notify(new ClaimSubmittedNotification($claim, 'claimant'));
        if ($report->user && (int) $report->user->id !== (int) $user->id) {
            $report->user->notify(new ClaimSubmittedNotification($claim, 'reporter'));
        }

        $reportType = $report->type instanceof ReportType
            ? $report->type
            : ReportType::tryFrom(strtoupper((string) $report->type));

        $targetRoute = $reportType === ReportType::FOUND ? 'found.show' : 'lost.show';

        return redirect()
            ->route($targetRoute, $report->id)
            ->with('success', 'Pengajuan klaim Anda berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function complete(Request $request, Claim $claim): RedirectResponse
    {
        $user = $request->user();
        $claim->load(['report.user', 'claimant']);
        $report = $claim->report;

        if (! $report) {
            return back()->withErrors([
                'claim' => 'Laporan barang terkait tidak ditemukan.',
            ]);
        }

        $isInvolved = (int) $claim->claimant_id === (int) $user->id
            || (int) $report->user_id === (int) $user->id;

        if (! $isInvolved) {
            abort(403, 'Anda tidak memiliki izin untuk mengonfirmasi serah terima klaim ini.');
        }

        if ($claim->status !== ClaimStatus::APPROVED) {
            return back()->withErrors([
                'claim' => 'Hanya klaim yang sudah disetujui admin yang dapat dikonfirmasi selesai.',
            ]);
        }

        DB::transaction(function () use ($user, $claim, $report): void {
            $claim->status = ClaimStatus::COMPLETED;
            $claim->save();

            if ($report->status !== ReportStatus::RESOLVED) {
                $report->status = ReportStatus::RESOLVED;
                $report->save();
            }

            ActivityLog::record($user, 'claim.completed', $claim, [
                'title' => $report->title,
                'from' => ClaimStatus::APPROVED->value,
                'to' => ClaimStatus::COMPLETED->value,
            ]);
        });

        if ($claim->claimant) {
            $claim->claimant->notify(new ClaimCompletedNotification($claim));
        }

        if ($report->user && (int) $report->user->id !== (int) $claim->claimant?->id) {
            $report->user->notify(new ClaimCompletedNotification($claim));
        }

        return back()->with('success', 'Serah terima barang berhasil dikonfirmasi selesai (Completed).');
    }
}
