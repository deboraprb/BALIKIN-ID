<?php

use App\Http\Controllers\Admin\AdminActivityController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminClaimController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMatchController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminReportFlagController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\FoundItemController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LostItemController;
use App\Http\Controllers\ReportFlagController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SmartMatchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::post('/chatbot/message', [ChatbotController::class, 'message'])
    ->middleware('throttle:30,1')
    ->name('chatbot.message');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:user,admin'])->group(function () {
    Route::get('/dashboard', [UserController::class, 'dashboard'])->name('user.dashboard');
    Route::get('/profile', [UserController::class, 'profile'])->name('user.profile');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('user.profile.update');
    Route::put('/profile/password', [UserController::class, 'updatePassword'])->name('user.password.update');
    Route::post('/notifications/{id}/read', [UserController::class, 'markNotificationRead'])->name('user.notifications.read');
    Route::post('/notifications/read-all', [UserController::class, 'markAllNotificationsRead'])->name('user.notifications.readAll');
    Route::post('/reports/{report}/claims', [ClaimController::class, 'store'])->name('claims.store');
    Route::patch('/claims/{claim}/complete', [ClaimController::class, 'complete'])->name('claims.complete');
    Route::post('/reports/{report}/flags', [ReportFlagController::class, 'store'])->name('reports.flags.store');

    Route::get('/my-reports', [UserReportController::class, 'index'])->name('user.reports.index');
    Route::get('/my-reports/{report}/edit', [UserReportController::class, 'edit'])->name('user.reports.edit');
    Route::put('/my-reports/{report}', [UserReportController::class, 'update'])->name('user.reports.update');
    Route::delete('/my-reports/{report}', [UserReportController::class, 'destroy'])->name('user.reports.destroy');
    Route::get('/my-claims', [UserController::class, 'claims'])->name('user.claims.index');
    Route::get('/notifications', [UserController::class, 'notifications'])->name('user.notifications.index');
    Route::get('/smartmatch', [SmartMatchController::class, 'index'])->name('user.matches.index');
    Route::patch('/smartmatch/{reportMatch}/dismiss', [SmartMatchController::class, 'dismiss'])->name('user.matches.dismiss');

    Route::get('/found-items/create', [FoundItemController::class, 'create'])->name('found.create');
    Route::post('/found-items', [FoundItemController::class, 'store'])->name('found.store');
    Route::get('/lost-items/create', [LostItemController::class, 'create'])->name('lost.create');
    Route::post('/lost-items', [LostItemController::class, 'store'])->name('lost.store');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [AdminReportController::class, 'show'])->name('reports.show');
        Route::patch('/reports/{report}/status', [AdminReportController::class, 'updateStatus'])->name('reports.updateStatus');
        Route::delete('/reports/{report}', [AdminReportController::class, 'destroy'])->name('reports.destroy');

        Route::get('/claims', [AdminClaimController::class, 'index'])->name('claims.index');
        Route::get('/claims/{claim}', [AdminClaimController::class, 'show'])->name('claims.show');
        Route::patch('/claims/{claim}/approve', [AdminClaimController::class, 'approve'])->name('claims.approve');
        Route::patch('/claims/{claim}/reject', [AdminClaimController::class, 'reject'])->name('claims.reject');
        Route::patch('/claims/{claim}/complete', [AdminClaimController::class, 'complete'])->name('claims.complete');

        Route::get('/flags', [AdminReportFlagController::class, 'index'])->name('flags.index');
        Route::patch('/flags/{flag}/resolve', [AdminReportFlagController::class, 'resolve'])->name('flags.resolve');
        Route::patch('/flags/{flag}/dismiss', [AdminReportFlagController::class, 'dismiss'])->name('flags.dismiss');

        Route::get('/matches', [AdminMatchController::class, 'index'])->name('matches.index');
        Route::post('/matches/scan', [AdminMatchController::class, 'scan'])->name('matches.scan');
        Route::patch('/matches/{reportMatch}/status', [AdminMatchController::class, 'updateStatus'])->name('matches.updateStatus');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.updateStatus');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');

        Route::get('/activities', [AdminActivityController::class, 'index'])->name('activities.index');
    });

Route::get('/found-items', [FoundItemController::class, 'index'])->name('found.index');
Route::get('/found-items/{id}', [FoundItemController::class, 'show'])->whereNumber('id')->name('found.show');

Route::get('/lost-items', [LostItemController::class, 'index'])->name('lost.index');
Route::get('/lost-items/{id}', [LostItemController::class, 'show'])->whereNumber('id')->name('lost.show');
