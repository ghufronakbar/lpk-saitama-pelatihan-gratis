<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReferralRequest;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola referral: nama + kode (docs/teknis/modul/06-referral.md).
 * Referral yang sudah dipakai tidak bisa dihapus, hanya dinonaktifkan.
 */
class ReferralController extends Controller
{
    public function index(): Response
    {
        $referrals = Referral::query()
            ->withCount([
                'users',
                'users as submitted_count' => fn (Builder $users) => self::withStatus($users, sent: true),
                'users as accepted_count' => fn (Builder $users) => self::withStatus($users, status: ApplicationStatus::Accepted),
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Referral $referral) => [
                ...$referral->summary(),
                'link' => route('home', ['ref' => $referral->code]),
                'users_count' => (int) $referral->users_count,
                'submitted_count' => (int) $referral->getAttribute('submitted_count'),
                'accepted_count' => (int) $referral->getAttribute('accepted_count'),
                'created_at' => $referral->created_at?->toIso8601String(),
            ])
            ->all();

        $participants = fn () => User::query()->where('role', UserRole::Participant)->whereNull('referral_id');

        return Inertia::render('admin/referrals/index', [
            'referrals' => $referrals,
            // Pembanding: peserta yang mendaftar tanpa kode.
            'unreferred' => [
                'users_count' => $participants()->count(),
                'submitted_count' => self::withStatus($participants(), sent: true)->count(),
                'accepted_count' => self::withStatus($participants(), status: ApplicationStatus::Accepted)->count(),
            ],
        ]);
    }

    public function store(ReferralRequest $request): RedirectResponse
    {
        $referral = Referral::create($request->values());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Referral {$referral->code} ditambahkan."]);

        return to_route('dashboard.referrals.index');
    }

    public function update(ReferralRequest $request, Referral $referral): RedirectResponse
    {
        $referral->update($request->values());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Referral {$referral->code} disimpan."]);

        return to_route('dashboard.referrals.index');
    }

    public function destroy(Referral $referral): RedirectResponse
    {
        $used = $referral->users()->count();

        if ($used > 0) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "Referral {$referral->code} sudah dipakai {$used} akun, jadi tidak bisa dihapus. Nonaktifkan saja.",
            ]);

            return to_route('dashboard.referrals.index');
        }

        $referral->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Referral {$referral->code} dihapus."]);

        return to_route('dashboard.referrals.index');
    }

    /**
     * Peserta yang pendaftarannya sudah dikirim (sent) atau berstatus tertentu.
     *
     * @param  Builder<User>  $users
     * @return Builder<User>
     */
    private static function withStatus(Builder $users, bool $sent = false, ?ApplicationStatus $status = null): Builder
    {
        return $users->whereHas('application', fn (Builder $application) => $sent
            ? $application->where('status', '!=', ApplicationStatus::Draft)
            : $application->where('status', $status));
    }
}
