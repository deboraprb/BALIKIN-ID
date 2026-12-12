<?php

namespace App\Http\Controllers;

use App\Enums\MatchStatus;
use App\Models\ReportMatch;
use App\Services\SmartMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmartMatchController extends Controller
{
    public function index(Request $request, SmartMatchService $smartMatch): View
    {
        $user = $request->user();
        $statusFilter = $request->string('status')->toString();

        $matches = ReportMatch::query()
            ->with(['lostReport.category', 'lostReport.user', 'foundReport.category', 'foundReport.user'])
            ->whereHas('lostReport')
            ->whereHas('foundReport')
            ->where(function ($query) use ($user): void {
                $query->whereHas('lostReport', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('foundReport', fn ($q) => $q->where('user_id', $user->id));
            })
            ->when(
                $statusFilter !== '',
                fn ($query) => $query->where('status', $statusFilter),
                fn ($query) => $query->whereIn('status', [MatchStatus::PROPOSED->value, MatchStatus::ACCEPTED->value]),
            )
            ->orderByDesc('confidence_score')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $reasonsMap = [];
        foreach ($matches as $match) {
            if ($match->lostReport && $match->foundReport) {
                $reasonsMap[$match->id] = $smartMatch->explainMatch($match->lostReport, $match->foundReport);
            }
        }

        return view('user.matches.index', compact('matches', 'reasonsMap', 'statusFilter'));
    }

    public function dismiss(Request $request, ReportMatch $reportMatch): RedirectResponse
    {
        $user = $request->user();
        $reportMatch->load(['lostReport', 'foundReport']);

        $isOwner = (int) $reportMatch->lostReport?->user_id === (int) $user->id
            || (int) $reportMatch->foundReport?->user_id === (int) $user->id;

        if (! $isOwner) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah rekomendasi kecocokan ini.');
        }

        $reportMatch->status = MatchStatus::REJECTED;
        $reportMatch->reviewed_by = $user->id;
        $reportMatch->reviewed_at = now();
        $reportMatch->save();

        return back()->with('success', 'Rekomendasi kecocokan berhasil diabaikan.');
    }
}
