<?php

use App\Http\Controllers\FoundItemController;
use App\Http\Controllers\LostItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/found-items', [FoundItemController::class, 'index'])->name('found.index');
Route::get('/found-items/create', [FoundItemController::class, 'create'])->name('found.create');
Route::post('/found-items', [FoundItemController::class, 'store'])->name('found.store');

Route::get('/lost-items', [LostItemController::class, 'index'])->name('lost.index');
Route::get('/lost-items/create', [LostItemController::class, 'create'])->name('lost.create');
Route::post('/lost-items', [LostItemController::class, 'store'])->name('lost.store');
