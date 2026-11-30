<?php

use App\Http\Controllers\FoundItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/found-items', [FoundItemController::class, 'index'])->name('found.index');
Route::get('/found-items/create', [FoundItemController::class, 'create'])->name('found.create');
Route::post('/found-items', [FoundItemController::class, 'store'])->name('found.store');
use Illuminate\Support\Facades\Session;

Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['id', 'en'], true)) {
        Session::put('locale', $locale);
    }

    return back();
})->name('lang.switch');