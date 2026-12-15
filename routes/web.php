<?php

use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('kebijakan-privasi', [PublicPageController::class, 'privacy'])->name('privacy');

// Area peserta — formulir pendaftaran (Fase 3 mengganti placeholder ini).
Route::middleware(['auth', 'role:participant'])->group(function () {
    Route::inertia('form', 'form/index')->name('form');
});

// Area admin — /dashboard/** (Fase 5).
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
