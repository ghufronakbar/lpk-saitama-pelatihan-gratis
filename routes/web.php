<?php

use App\Http\Controllers\Participant\DocumentController;
use App\Http\Controllers\Participant\DraftController;
use App\Http\Controllers\Participant\FormController;
use App\Http\Controllers\Participant\StepController;
use App\Http\Controllers\Participant\SubmitController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('kebijakan-privasi', [PublicPageController::class, 'privacy'])->name('privacy');

// Area peserta — formulir pendaftaran (docs/teknis/modul/03-formulir.md).
Route::middleware(['auth', 'role:participant'])->group(function () {
    Route::get('form', [FormController::class, 'show'])->name('form');
    Route::patch('form/draft', DraftController::class)->middleware('throttle:120,1')->name('form.draft');
    Route::post('form/langkah/{step}', StepController::class)->whereIn('step', ['1', '2', '3'])->name('form.step');
    Route::post('form/kirim', SubmitController::class)->middleware('throttle:10,1')->name('form.submit');

    // Berkas (docs/teknis/modul/04-berkas.md). {type} = enum DocumentType, selain itu 404.
    Route::get('form/berkas/{type}', [DocumentController::class, 'show'])->name('form.documents.show');
    Route::post('form/berkas/{type}', [DocumentController::class, 'store'])->middleware('throttle:uploads')->name('form.documents.store');
    Route::delete('form/berkas/{type}', [DocumentController::class, 'destroy'])->middleware('throttle:uploads')->name('form.documents.destroy');
});

// Area admin — /dashboard/** (Fase 5).
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
