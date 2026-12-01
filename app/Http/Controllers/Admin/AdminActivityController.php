<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminActivityController extends Controller
{
    public function index(Request $request): View
    {
        $activities = ActivityLog::query()
            ->with('actor')
            ->when($request->filled('action'), function ($query) use ($request) {
                $query->where('action', $request->string('action')->toString());
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $availableActions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.activities.index', compact('activities', 'availableActions'));
    }
}
