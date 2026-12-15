<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Referral;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Admin mengubah referral seorang pendaftar (K-37), mis. peserta lupa mengisi kode.
 * Referral disimpan di akun (users.referral_id), jadi ikut berubah di semua tampilan.
 */
class ApplicationReferralController extends Controller
{
    public function __invoke(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('changeReferral', $application);

        $request->validate([
            'referral_id' => ['nullable', 'integer', Rule::exists(Referral::class, 'id')],
        ], [
            'referral_id.integer' => 'Referral tidak ditemukan.',
            'referral_id.exists' => 'Referral tidak ditemukan.',
        ]);

        $referral = $request->filled('referral_id')
            ? Referral::query()->whereKey($request->integer('referral_id'))->firstOrFail()
            : null;

        $user = $application->user;
        $user->referral()->associate($referral);
        $user->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $referral === null
                ? 'Pendaftar ini sekarang tanpa referral.'
                : "Referral diubah menjadi {$referral->label()}.",
        ]);

        return to_route('dashboard.applications.show', $application);
    }
}
