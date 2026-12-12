<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\MatchStatus;
use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
use App\Models\ReportFlag;
use App\Models\ReportMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LostItemController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $reports = Report::query()
            ->with('category')
            ->publishedOfType(ReportType::LOST)
            ->filterBy($request->only(['q', 'category', 'location', 'color', 'date_from', 'date_to']))
            ->orderByDesc('published_at')
            ->get();

        return view('lost.index', compact('categories', 'reports'));
    }

    public function create(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('lost.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string'],
            'color' => ['nullable', 'string', 'max:50'],
            'additional_info' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_at' => ['nullable', 'date'],
            'location_area' => ['required', 'string', 'max:255'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('lost-items', 'public');
        }

        $now = now();

        $report = new Report;
        $report->user_id = $request->user()->id;
        $report->category_id = $validated['category_id'];
        $report->type = ReportType::LOST;
        $report->title = $validated['title'];
        $report->description = $validated['description'];
        $report->color = filled($validated['color'] ?? null) ? trim($validated['color']) : null;
        $report->additional_info = $validated['additional_info'] ?? null;
        $report->photo = $photoPath;
        $report->latitude = $validated['latitude'] ?? null;
        $report->longitude = $validated['longitude'] ?? null;
        $report->event_at = $validated['event_at'] ?? null;
        $report->location_area = $validated['location_area'];
        $report->status = ReportStatus::DRAFT;
        $report->published_at = null;
        $report->save();

        return redirect()
            ->route('lost.index')
            ->with('success', 'Laporan barang hilang berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function show(int $id): View
    {
        $authId = auth()->id();

        $report = Report::query()
            ->with(['category', 'user'])
            ->select([
                'id',
                'user_id',
                'category_id',
                'type',
                'title',
                'description',
                'color',
                'additional_info',
                'photo',
                'latitude',
                'longitude',
                'event_at',
                'location_area',
                'status',
                'published_at',
                'created_at',
            ])
            ->where('id', $id)
            ->whereRaw('LOWER(type) = ?', ['lost'])
            ->where(function ($query) use ($authId): void {
                $query->whereIn('status', [ReportStatus::PUBLISHED->value, ReportStatus::RESOLVED->value]);
                if ($authId !== null) {
                    $query->orWhere(function ($ownerQuery) use ($authId): void {
                        $ownerQuery->where('user_id', $authId)
                            ->where('status', ReportStatus::DRAFT->value);
                    });
                }
            })
            ->firstOrFail();

        $userClaim = $authId !== null
            ? Claim::query()
                ->where('report_id', $report->id)
                ->where('claimant_id', $authId)
                ->whereNotIn('status', [ClaimStatus::WITHDRAWN->value])
                ->latest()
                ->first()
            : null;

        $handoverClaim = $authId !== null
            ? Claim::query()
                ->with(['claimant', 'report.user'])
                ->where('report_id', $report->id)
                ->whereIn('status', [ClaimStatus::APPROVED->value, ClaimStatus::COMPLETED->value])
                ->where(function ($query) use ($authId, $report): void {
                    $query->where('claimant_id', $authId);
                    if ((int) $report->user_id === (int) $authId) {
                        $query->orWhereNotNull('id');
                    }
                })
                ->latest()
                ->first()
            : null;

        $userHasOpenFlag = $authId !== null
            && ReportFlag::query()
                ->where('report_id', $report->id)
                ->where('reporter_id', $authId)
                ->where('status', ReportFlagStatus::OPEN->value)
                ->exists();

        $relatedMatches = ReportMatch::query()
            ->with(['foundReport.category'])
            ->where('lost_report_id', $report->id)
            ->whereIn('status', [MatchStatus::PROPOSED->value, MatchStatus::ACCEPTED->value])
            ->whereHas('foundReport', fn ($query) => $query->where('status', ReportStatus::PUBLISHED->value))
            ->orderByDesc('confidence_score')
            ->take(3)
            ->get();

        return view('lost.show', compact('report', 'userClaim', 'handoverClaim', 'userHasOpenFlag', 'relatedMatches'));
    }
}
