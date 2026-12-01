<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->withCount(['reports', 'claims'])
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->string('role')->toString());
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%' . $request->string('q')->toString() . '%';
                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('name', 'like', $keyword)
                        ->orWhere('email', 'like', $keyword);
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        $user->loadCount(['reports', 'claims']);
        $recentReports = $user->reports()->with('category')->latest()->take(5)->get();

        return view('admin.users.show', compact('user', 'recentReports'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $allowedStatuses = array_map(fn (UserStatus $status) => $status->value, UserStatus::cases());

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($allowedStatuses)],
        ]);

        if ($user->id === $request->user()->id && $validated['status'] === UserStatus::SUSPENDED->value) {
            return back()->withErrors([
                'status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $oldStatus = $user->status instanceof UserStatus ? $user->status->value : (string) $user->status;
        $user->status = UserStatus::from($validated['status']);
        $user->save();

        ActivityLog::record($request->user(), 'admin.user.status_updated', $user, [
            'name' => $user->name,
            'from' => $oldStatus,
            'to' => $validated['status'],
        ]);

        return back()->with('success', 'Status pengguna berhasil diperbarui.');
    }
}
