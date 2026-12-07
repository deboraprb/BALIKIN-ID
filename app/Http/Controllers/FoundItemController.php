<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Claim;
use App\Models\Report;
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

        $query = DB::table('reports')
            ->leftJoin('categories', 'reports.category_id', '=', 'categories.id')
            ->whereRaw('LOWER(reports.type) = ?', ['found'])
            ->where('reports.status', ReportStatus::PUBLISHED->value)
            ->whereNull('reports.deleted_at');

        if ($request->filled('category')) {
            $query->where('reports.category_id', $request->category);
        }

        if ($request->filled('location')) {
            $query->where('reports.location_area', 'like', '%'.$request->location.'%');
        }

        $items = $query
            ->select(
                'reports.id',
                'reports.title',
                'reports.description',
                'reports.photo',
                'reports.latitude',
                'reports.longitude',
                'reports.event_at',
                'reports.location_area',
                'reports.status',
                'reports.published_at',
                'categories.name as category_name'
            )
            ->orderByDesc('reports.created_at')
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
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_at' => ['nullable', 'date'],
            'location_area' => ['required', 'string', 'max:255'],
            'private_location_details' => ['nullable', 'string'],
            'private_identification_details' => ['nullable', 'string'],
        ]);

        $userId = auth()->id() ?? DB::table('users')->value('id');
        if (! $userId) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Silakan masuk terlebih dahulu untuk mengirim laporan barang temuan.']);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('found-items', 'public');
        }

        $now = now();

        $report = new Report;
        $report->user_id = $userId;
        $report->category_id = $validated['category_id'];
        $report->type = ReportType::FOUND;
        $report->title = $validated['title'];
        $report->description = $validated['description'];
        $report->photo = $photoPath;
        $report->latitude = $validated['latitude'] ?? null;
        $report->longitude = $validated['longitude'] ?? null;
        $report->event_at = $validated['event_at'] ?? $now;
        $report->location_area = $validated['location_area'];
        $report->private_location_details = $validated['private_location_details'] ?? null;
        $report->private_identification_details = $validated['private_identification_details'] ?? null;
        $report->status = ReportStatus::PUBLISHED;
        $report->published_at = $now;
        $report->save();

        return redirect()
            ->route('found.index')
            ->with('success', 'Laporan barang temuan berhasil disimpan.');
    }

    public function show(int $id): View
    {
        $item = Report::query()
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
            ->whereRaw('LOWER(type) = ?', ['found'])
            ->whereIn('status', [ReportStatus::PUBLISHED->value, ReportStatus::RESOLVED->value])
            ->firstOrFail();

        $userClaim = auth()->check()
            ? Claim::query()
                ->where('report_id', $item->id)
                ->where('claimant_id', auth()->id())
                ->whereNotIn('status', [ClaimStatus::WITHDRAWN->value])
                ->latest()
                ->first()
            : null;

        return view('found.show', compact('item', 'userClaim'));
    }
}
