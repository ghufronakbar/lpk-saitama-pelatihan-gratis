<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\ApplicationDocumentController;
use App\Http\Controllers\Admin\ApplicationExportController;
use App\Http\Controllers\Admin\ApplicationReferralController;
use App\Http\Controllers\Admin\ApplicationSelectionController;
use App\Http\Controllers\Admin\ApplicationStatusController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReferralController;
use App\Http\Controllers\Admin\SelectionScheduleController;
use App\Http\Controllers\AnnouncementPopupController;
use App\Http\Controllers\Participant\DocumentController;
use App\Http\Controllers\Participant\DraftController;
use App\Http\Controllers\Participant\FormController;
use App\Http\Controllers\Participant\RegionController;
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

    // Pilihan dropdown alamat berjenjang (K-29): /form/wilayah, /form/wilayah/{kode induk}.
    Route::get('form/wilayah/{code?}', RegionController::class)
        ->where('code', '\d{2}|\d{4}|\d{6,7}')
        ->middleware('throttle:120,1')
        ->name('form.regions');

    // Berkas (docs/teknis/modul/04-berkas.md). {type} = enum DocumentType, selain itu 404.
    Route::get('form/berkas/{type}', [DocumentController::class, 'show'])->name('form.documents.show');
    Route::post('form/berkas/{type}', [DocumentController::class, 'store'])->middleware('throttle:uploads')->name('form.documents.store');
    Route::delete('form/berkas/{type}', [DocumentController::class, 'destroy'])->middleware('throttle:uploads')->name('form.documents.destroy');

    // Popup pengumuman (docs/teknis/modul/08-pengumuman.md): peserta menutupnya.
    Route::post('pengumuman/tutup', [AnnouncementPopupController::class, 'dismiss'])->middleware('throttle:60,1')->name('announcement.dismiss');
});

// Gambar popup pengumuman: peserta (selama aktif) dan admin (pratinjau).
Route::get('pengumuman/gambar', [AnnouncementPopupController::class, 'image'])->middleware('auth')->name('announcement.image');

// Area admin — /dashboard/** (docs/teknis/modul/05-dashboard-admin.md).
Route::middleware(['auth', 'role:admin'])->prefix('dashboard')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::name('dashboard.applications.')->prefix('pendaftar')->group(function () {
        Route::get('/', [ApplicationController::class, 'index'])->name('index');
        Route::get('export', ApplicationExportController::class)->middleware('throttle:10,1')->name('export');
        Route::get('{application}', [ApplicationController::class, 'show'])->name('show');
        Route::delete('{application}', [ApplicationController::class, 'destroy'])->name('destroy');
        Route::patch('{application}/status', ApplicationStatusController::class)->name('status');
        Route::patch('{application}/jadwal-seleksi', ApplicationSelectionController::class)->name('selection');
        Route::patch('{application}/referral', ApplicationReferralController::class)->name('referral');
        Route::get('{application}/berkas/{type}', ApplicationDocumentController::class)->name('documents.show');
    });

    // Referral (docs/teknis/modul/06-referral.md).
    Route::name('dashboard.referrals.')->prefix('referral')->group(function () {
        Route::get('/', [ReferralController::class, 'index'])->name('index');
        Route::post('/', [ReferralController::class, 'store'])->name('store');
        Route::put('{referral}', [ReferralController::class, 'update'])->name('update');
        Route::delete('{referral}', [ReferralController::class, 'destroy'])->name('destroy');
    });

    // Tempat & jadwal seleksi (docs/teknis/modul/07-seleksi.md).
    Route::name('dashboard.selections.')->prefix('seleksi')->group(function () {
        Route::get('/', [SelectionScheduleController::class, 'index'])->name('index');
        Route::post('/', [SelectionScheduleController::class, 'store'])->name('store');
        Route::put('{schedule}', [SelectionScheduleController::class, 'update'])->name('update');
        Route::delete('{schedule}', [SelectionScheduleController::class, 'destroy'])->name('destroy');
    });

    // Popup pengumuman untuk peserta (docs/teknis/modul/08-pengumuman.md).
    // POST, bukan PUT: form ini bisa membawa file (multipart).
    Route::name('dashboard.announcement.')->prefix('pengumuman')->group(function () {
        Route::get('/', [AnnouncementController::class, 'edit'])->name('edit');
        Route::post('/', [AnnouncementController::class, 'update'])->name('update');
        Route::patch('status', [AnnouncementController::class, 'status'])->name('status');
    });
});

require __DIR__.'/settings.php';
