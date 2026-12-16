<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property UserRole $role
 * @property int|null $referral_id
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Application|null $application
 * @property-read Referral|null $referral
 */
// `role` dan `referral_id` sengaja tidak fillable: hanya diisi lewat kode
// (CreateNewUser, seeder, aksi admin), bukan langsung dari request.
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'participant',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Pendaftaran milik peserta. Dibuat bersama akunnya (CreateNewUser).
     *
     * @return HasOne<Application, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(Application::class);
    }

    /**
     * Referral yang dipakai saat register (K-34). Wajib untuk peserta, dijaga juga
     * oleh CHECK di database (K-41). Hanya akun admin yang boleh kosong.
     *
     * @return BelongsTo<Referral, $this>
     */
    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    /**
     * Ambil pendaftaran peserta, atau buat draft kosong jika belum ada.
     * Aman dari request bersamaan karena `user_id` unik (createOrFirst).
     */
    public function ensureApplication(): Application
    {
        if ($this->application === null) {
            $this->setRelation('application', $this->application()->firstOrCreate());
        }

        /** @var Application */
        return $this->application;
    }

    /**
     * Email tautan atur ulang kata sandi (menggantikan template bawaan Laravel).
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isParticipant(): bool
    {
        return $this->role === UserRole::Participant;
    }

    /**
     * Halaman awal setelah login (admin → /dashboard, peserta → /form).
     */
    public function homePath(): string
    {
        return $this->role->homePath();
    }
}
