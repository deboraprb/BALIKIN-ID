<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FoundItemController extends Controller
{
    public function index(Request $request)
    {
        $categories = DB::table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $query = DB::table('reports')
            ->leftJoin('categories', 'reports.category_id', '=', 'categories.id')
            ->where('reports.type', 'found')
            ->whereNull('reports.deleted_at');

        if ($request->filled('category')) {
            $query->where('reports.category_id', $request->category);
        }

        if ($request->filled('location')) {
            $query->where('reports.location_area', 'like', '%' . $request->location . '%');
        }

        $items = $query
            ->select(
                'reports.id',
                'reports.title',
                'reports.description',
                'reports.event_at',
                'reports.location_area',
                'reports.photo_path',
                'reports.status',
                'reports.published_at',
                'categories.name as category_name'
            )
            ->orderByDesc('reports.created_at')
            ->get();

        return view('found.index', compact('items', 'categories'));
    }

    public function create()
    {
        $categories = DB::table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('found.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string'],
            'event_at' => ['nullable', 'date'],
            'location_area' => ['required', 'string', 'max:255'],
            'private_location_details' => ['nullable', 'string'],
            'private_identification_details' => ['nullable', 'string'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('found-items', 'public');
        }

        $userId = auth()->id() ?? DB::table('users')->value('id') ?? 1;
        $now = now();

        DB::table('reports')->insert([
            'user_id' => $userId,
            'category_id' => $validated['category_id'],
            'type' => 'found',
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_at' => $validated['event_at'] ?? $now,
            'location_area' => $validated['location_area'],
            'photo_path' => $photoPath,
            'private_location_details' => $validated['private_location_details'] ?? null,
            'private_identification_details' => $validated['private_identification_details'] ?? null,
            'status' => 'published',
            'published_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect('/found-items')->with('success', 'Laporan barang temuan berhasil disimpan.');
    }
}