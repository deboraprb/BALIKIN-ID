<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FoundItemController;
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
Route::get('/found-items', [FoundItemController::class, 'index'])->name('found.index');
Route::get('/found-items/create', [FoundItemController::class, 'create'])->name('found.create');
Route::post('/found-items', [FoundItemController::class, 'store'])->name('found.store');
