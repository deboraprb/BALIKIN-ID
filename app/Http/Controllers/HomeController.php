<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $selectedType = ReportType::tryFrom(strtoupper((string) $request->input('type')));

        $latestReports = Report::query()
            ->with('category')
            ->publishedOfType($selectedType)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        return view('welcome', [
            'latestReports' => $latestReports,
            'selectedType' => $selectedType?->value,
        ]);
    }
}
