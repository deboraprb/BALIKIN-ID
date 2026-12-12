<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MatchStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ReportMatch;
use App\Services\SmartMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminMatchController extends Controller
{
    public function index(Request $request, SmartMatchService $smartMatch): View
    {
        $matches = ReportMatch::query()
            ->with(['lostReport.category', 'lostReport.user', 'foundReport.category', 'foundReport.user', 'reviewer'])
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->orderByDesc('confidence_score')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $reasonsMap = [];
        foreach ($matches as $match) {
            if ($match->lostReport && $match->foundReport) {
                $reasonsMap[$match->id] = $smartMatch->explainMatch($match->lostReport, $match->foundReport);
            }
        }

        $proposedCount = ReportMatch::query()->where('status', MatchStatus::PROPOSED->value)->count();

        return view('admin.matches.index', compact('matches', 'reasonsMap', 'proposedCount'));
    }

    public function scan(Request $request, SmartMatchService $smartMatch): RedirectResponse
    {
        $createdCount = $smartMatch->scanAllPublished(notify: true);

        ActivityLog::record($request->user(), 'admin.match.scanned', null, [
            'name' => "{$createdCount} kecocokan baru ditemukan",
        ]);

        $message = $createdCount > 0
            ? "Pemindaian SmartMatch selesai. Ditemukan {$createdCount} rekomendasi kecocokan baru dan notifikasi telah dikirim."
            : 'Pemindaian SmartMatch selesai. Tidak ditemukan rekomendasi kecocokan baru.';

        return back()->with('success', $message);
    }

    public function updateStatus(Request $request, ReportMatch $reportMatch): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([MatchStatus::ACCEPTED->value, MatchStatus::REJECTED->value])],
        ]);

        $reportMatch->load(['lostReport', 'foundReport']);
        $oldStatus = $reportMatch->status instanceof MatchStatus ? $reportMatch->status->value : (string) $reportMatch->status;
        $newStatus = $validated['status'];

        $reportMatch->status = MatchStatus::from($newStatus);
        $reportMatch->reviewed_by = $request->user()->id;
        $reportMatch->reviewed_at = now();
        $reportMatch->save();

        ActivityLog::record(
            $request->user(),
            $newStatus === MatchStatus::ACCEPTED->value ? 'admin.match.accepted' : 'admin.match.rejected',
            $reportMatch,
            [
                'title' => ($reportMatch->lostReport?->title ?? 'Hilang').' ↔ '.($reportMatch->foundReport?->title ?? 'Temuan'),
                'from' => $oldStatus,
                'to' => $newStatus,
            ]
        );

        return back()->with('success', 'Status kecocokan SmartMatch berhasil diperbarui.');
    }
}
