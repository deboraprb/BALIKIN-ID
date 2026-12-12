<?php

namespace App\Http\Controllers;

use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportFlag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportFlagController extends Controller
{
    public function store(Request $request, Report $report): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($report->status, [ReportStatus::PUBLISHED, ReportStatus::RESOLVED], true)) {
            return back()->withErrors([
                'flag' => 'Laporan ini tidak dapat ditandai mencurigakan.',
            ]);
        }

        if ((int) $report->user_id === (int) $user->id) {
            return back()->withErrors([
                'flag' => 'Anda tidak dapat melaporkan laporan yang Anda buat sendiri.',
            ]);
        }

        $alreadyOpen = ReportFlag::query()
            ->where('report_id', $report->id)
            ->where('reporter_id', $user->id)
            ->where('status', ReportFlagStatus::OPEN->value)
            ->exists();

        if ($alreadyOpen) {
            return back()->withErrors([
                'flag' => 'Anda sudah melaporkan laporan ini dan sedang ditinjau oleh admin.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', Rule::in(array_keys(ReportFlag::reasonOptions()))],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $flag = new ReportFlag;
        $flag->report_id = $report->id;
        $flag->reporter_id = $user->id;
        $flag->reason = $validated['reason'];
        $flag->details = $validated['details'] ?? null;
        $flag->status = ReportFlagStatus::OPEN;
        $flag->save();

        return back()->with('success', 'Laporan mencurigakan berhasil dikirim dan akan segera ditinjau oleh admin.');
    }
}
