<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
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
            ->whereRaw('LOWER(type) = ?', ['lost'])
            ->where('status', ReportStatus::PUBLISHED)
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category_id', $request->input('category'));
            })
            ->when($request->filled('location'), function ($query) use ($request) {
                $query->where('location_area', 'like', '%'.$request->input('location').'%');
            })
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
        $report->photo = $photoPath;
        $report->latitude = $validated['latitude'] ?? null;
        $report->longitude = $validated['longitude'] ?? null;
        $report->event_at = $validated['event_at'] ?? null;
        $report->location_area = $validated['location_area'];
        $report->status = ReportStatus::PUBLISHED;
        $report->published_at = $now;
        $report->save();

        return redirect()
            ->route('lost.index')
            ->with('success', 'Laporan barang hilang berhasil disimpan.');
    }

    public function show(int $id): View
    {
        $report = Report::query()
            ->with('category')
            ->select([
                'id',
                'user_id',
                'category_id',
                'type',
                'title',
                'description',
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
            ->whereIn('status', [ReportStatus::PUBLISHED->value, ReportStatus::RESOLVED->value])
            ->firstOrFail();

        $userClaim = auth()->check()
            ? Claim::query()
                ->where('report_id', $report->id)
                ->where('claimant_id', auth()->id())
                ->whereNotIn('status', [ClaimStatus::WITHDRAWN->value])
                ->latest()
                ->first()
            : null;

        return view('lost.show', compact('report', 'userClaim'));
    }
}
