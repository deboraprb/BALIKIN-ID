<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FoundItemController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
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
});

Route::get('/found-items', [FoundItemController::class, 'index'])->name('found.index');
Route::get('/found-items/create', [FoundItemController::class, 'create'])->name('found.create');
Route::post('/found-items', [FoundItemController::class, 'store'])->name('found.store');