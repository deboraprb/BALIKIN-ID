<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
use App\Models\ReportFlag;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'lost_reports' => Report::query()->whereRaw('LOWER(type) = ?', ['lost'])->count(),
            'found_reports' => Report::query()->whereRaw('LOWER(type) = ?', ['found'])->count(),
            'total_users' => User::query()->count(),
            'pending_reports' => Report::query()->where('status', ReportStatus::DRAFT->value)->count(),
            'completed_reports' => Report::query()
                ->whereIn('status', [ReportStatus::RESOLVED->value, ReportStatus::CLOSED->value])
                ->count(),
            'active_categories' => Category::query()->where('is_active', true)->count(),
            'pending_claims' => Claim::query()->where('status', ClaimStatus::PENDING->value)->count(),
            'open_flags' => ReportFlag::query()->where('status', ReportFlagStatus::OPEN->value)->count(),
        ];

        $categoryStats = Category::query()
            ->withCount([
                'reports',
                'reports as lost_reports_count' => function ($query): void {
                    $query->whereRaw('LOWER(type) = ?', ['lost']);
                },
                'reports as found_reports_count' => function ($query): void {
                    $query->whereRaw('LOWER(type) = ?', ['found']);
                },
                'reports as resolved_reports_count' => function ($query): void {
                    $query->whereIn('status', [ReportStatus::RESOLVED->value, ReportStatus::CLOSED->value]);
                },
            ])
            ->orderByDesc('reports_count')
            ->orderBy('name')
            ->get();

        $totalCategorizedReports = max(1, (int) $categoryStats->sum('reports_count'));

        $recentReports = Report::query()
            ->with(['category', 'user'])
            ->latest()
            ->take(5)
            ->get();

        $recentActivities = ActivityLog::query()
            ->with('actor')
            ->latest('created_at')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'categoryStats',
            'totalCategorizedReports',
            'recentReports',
            'recentActivities',
        ));
    }
}
