<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\MatchStatus;
use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Claim;
use App\Models\Report;
use App\Models\ReportFlag;
use App\Models\ReportMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FoundItemController extends Controller
{
    public function index(Request $request): View
    {
        $categories = DB::table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $items = Report::query()
            ->with('category')
            ->publishedOfType(ReportType::FOUND)
            ->filterBy($request->only(['q', 'category', 'location', 'color', 'date_from', 'date_to']))
            ->orderByDesc('created_at')
            ->get();

        return view('found.index', compact('items', 'categories'));
    }

    public function create(): View
    {
        $categories = DB::table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('found.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string'],
            'color' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_at' => ['nullable', 'date'],
            'location_area' => ['required', 'string', 'max:255'],
            'private_location_details' => ['nullable', 'string'],
            'private_identification_details' => ['nullable', 'string'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('found-items', 'public');
        }

        $now = now();

        $report = new Report;
        $report->user_id = $request->user()->id;
        $report->category_id = $validated['category_id'];
        $report->type = ReportType::FOUND;
        $report->title = $validated['title'];
        $report->description = $validated['description'];
        $report->color = filled($validated['color'] ?? null) ? trim($validated['color']) : null;
        $report->photo = $photoPath;
        $report->latitude = $validated['latitude'] ?? null;
        $report->longitude = $validated['longitude'] ?? null;
        $report->event_at = $validated['event_at'] ?? $now;
        $report->location_area = $validated['location_area'];
        $report->private_location_details = $validated['private_location_details'] ?? null;
        $report->private_identification_details = $validated['private_identification_details'] ?? null;
        $report->status = ReportStatus::DRAFT;
        $report->published_at = null;
        $report->save();

        return redirect()
            ->route('found.index')
            ->with('success', 'Laporan barang temuan berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function show(int $id): View
    {
        $authId = auth()->id();

        $item = Report::query()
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
            ->whereRaw('LOWER(type) = ?', ['found'])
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
                ->where('report_id', $item->id)
                ->where('claimant_id', $authId)
                ->whereNotIn('status', [ClaimStatus::WITHDRAWN->value])
                ->latest()
                ->first()
            : null;

        $handoverClaim = $authId !== null
            ? Claim::query()
                ->with(['claimant', 'report.user'])
                ->where('report_id', $item->id)
                ->whereIn('status', [ClaimStatus::APPROVED->value, ClaimStatus::COMPLETED->value])
                ->where(function ($query) use ($authId, $item): void {
                    $query->where('claimant_id', $authId);
                    if ((int) $item->user_id === (int) $authId) {
                        $query->orWhereNotNull('id');
                    }
                })
                ->latest()
                ->first()
            : null;

        $userHasOpenFlag = $authId !== null
            && ReportFlag::query()
                ->where('report_id', $item->id)
                ->where('reporter_id', $authId)
                ->where('status', ReportFlagStatus::OPEN->value)
                ->exists();

        $relatedMatches = ReportMatch::query()
            ->with(['lostReport.category'])
            ->where('found_report_id', $item->id)
            ->whereIn('status', [MatchStatus::PROPOSED->value, MatchStatus::ACCEPTED->value])
            ->whereHas('lostReport', fn ($query) => $query->where('status', ReportStatus::PUBLISHED->value))
            ->orderByDesc('confidence_score')
            ->take(3)
            ->get();

        return view('found.show', compact('item', 'userClaim', 'handoverClaim', 'userHasOpenFlag', 'relatedMatches'));
    }
}
