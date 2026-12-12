<?php

namespace App\Http\Controllers;

use App\Enums\MatchStatus;
use App\Enums\ReportType;
use App\Models\ReportMatch;
use App\Services\SmartMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function dashboard(SmartMatchService $smartMatch): View
    {
        $user = Auth::user();

        $reports = $user->reports()->with(['claims' => function ($query): void {
            $query->with('claimant')->latest();
        }])->latest()->get();
        $claims = $user->claims()->with(['report.user'])->latest()->get();
        $notifications = $user->notifications()->latest()->take(10)->get();

        $smartMatches = ReportMatch::query()
            ->with(['lostReport.category', 'foundReport.category'])
            ->whereIn('status', [MatchStatus::PROPOSED->value, MatchStatus::ACCEPTED->value])
            ->whereHas('lostReport')
            ->whereHas('foundReport')
            ->where(function ($query) use ($user): void {
                $query->whereHas('lostReport', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('foundReport', fn ($q) => $q->where('user_id', $user->id));
            })
            ->orderByDesc('confidence_score')
            ->take(5)
            ->get();

        $smartMatchReasons = [];
        foreach ($smartMatches as $match) {
            if ($match->lostReport && $match->foundReport) {
                $smartMatchReasons[$match->id] = $smartMatch->explainMatch($match->lostReport, $match->foundReport);
            }
        }

        $lostReportsCount = $reports->filter(fn ($report): bool => $report->type === ReportType::LOST)->count();
        $foundReportsCount = $reports->filter(fn ($report): bool => $report->type === ReportType::FOUND)->count();

        return view('user.dashboard', [
            'user' => $user,
            'reports' => $reports,
            'lostReportsCount' => $lostReportsCount,
            'foundReportsCount' => $foundReportsCount,
            'claims' => $claims,
            'smartMatches' => $smartMatches,
            'smartMatchReasons' => $smartMatchReasons,
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function claims(Request $request): View
    {
        $claims = $request->user()
            ->claims()
            ->with(['report.category', 'report.user'])
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('user.claims.index', compact('claims'));
    }

    public function notifications(Request $request): View
    {
        $user = $request->user();
        $filter = $request->string('filter')->toString();

        $query = $filter === 'unread'
            ? $user->unreadNotifications()
            : $user->notifications();

        $notifications = $query->latest()->paginate(15)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();

        return view('user.notifications.index', compact('notifications', 'unreadCount', 'filter'));
    }

    public function profile(): View
    {
        return view('user.profile', [
            'user' => Auth::user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($request->filled('username')) {
            $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'username' => filled($validated['username'] ?? null) ? $validated['username'] : null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::min(8), 'confirmed'],
        ]);

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('password_success', 'Kata sandi berhasil diubah.');
    }

    public function markNotificationRead(string $id): RedirectResponse
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back();
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        Auth::user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
