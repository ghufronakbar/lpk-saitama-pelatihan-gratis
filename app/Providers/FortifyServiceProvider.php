<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\ReferralCode;
use App\Support\Sanitizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as FortifyPasswordResetLinkController;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        $this->app->bind(FortifyPasswordResetLinkController::class, PasswordResetLinkController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Login dengan email ATAU nomor HP di satu kolom (`login`).
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = self::findUserByIdentifier($request->input(Fortify::username()));
            $password = (string) $request->input('password');

            if ($user === null) {
                // Tetap lakukan hashing (biaya setara Hash::check) agar waktu respons
                // tidak membocorkan ada/tidaknya akun.
                Hash::make($password);

                return null;
            }

            return Hash::check($password, $user->password) ? $user : null;
        });
    }

    /**
     * Cari user dari input login: mengandung "@" → email, selain itu → nomor HP.
     */
    public static function findUserByIdentifier(mixed $identifier): ?User
    {
        $key = self::normalizeIdentifier($identifier);

        if ($key === '') {
            return null;
        }

        return str_contains($key, '@')
            ? User::where('email', $key)->first()
            : User::where('phone', $key)->first();
    }

    /**
     * Identitas login yang sudah dinormalisasi (email lowercase / nomor 08…).
     */
    public static function normalizeIdentifier(mixed $identifier): string
    {
        $identifier = is_string($identifier) ? trim($identifier) : '';

        return str_contains($identifier, '@')
            ? Sanitizer::email($identifier)
            : PhoneNumber::normalize($identifier);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(function (Request $request) {
            // Dari tautan referral (CaptureReferralCode), termasuk yang lewat landing page dulu.
            $referralCode = $request->session()->get(ReferralCode::SESSION_KEY);

            return Inertia::render('auth/register', [
                'passwordRules' => Password::defaults()->toPasswordRulesString(),
                'referralCode' => is_string($referralCode) ? $referralCode : '',
                // Dikunci hanya jika ?ref= di URL ini berisi kode (K-50). "?ref", "?ref=", dan kode yang
                // bentuknya tidak valid tetap bisa diisi, supaya kolom wajib ini tidak terkunci kosong.
                'referralLocked' => ReferralCode::fromLink($request->query('ref')) !== null,
            ]);
        });

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        // Kunci memakai identitas yang sudah dinormalisasi, sehingga "0812…" dan
        // "+62812…" berbagi kuota percobaan yang sama.
        RateLimiter::for('login', function (Request $request) {
            $identity = self::normalizeIdentifier($request->input(Fortify::username()));

            return Limit::perMinute(5)->by(Str::transliterate($identity.'|'.$request->ip()));
        });
    }
}
