<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $type = ReportType::tryFrom(strtoupper((string) $request->input('type')));

        $reports = Report::query()
            ->with('category')
            ->publishedOfType($type)
            ->filterBy($request->only(['q', 'category', 'location', 'color', 'date_from', 'date_to']))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return view('search.index', [
            'categories' => $categories,
            'reports' => $reports,
            'selectedType' => $type?->value,
        ]);
    }
}
