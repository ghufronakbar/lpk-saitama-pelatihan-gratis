<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ReferralFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sumber pendaftar (orang, sekolah, atau kampanye) yang dilacak lewat kode (K-34).
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read int|null $users_count
 */
#[Fillable(['name', 'code', 'is_active'])]
class Referral extends Model
{
    /** @use HasFactory<ReferralFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Akun peserta yang mendaftar dengan kode ini (atau diatur admin).
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Label pilihan dropdown, mis. "Budi Santoso (BUDI01)". */
    public function label(): string
    {
        return "{$this->name} ({$this->code})";
    }

    /**
     * Data yang dikirim ke frontend (formulir peserta & dashboard).
     *
     * @return array{id: int, name: string, code: string, is_active: bool}
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'is_active' => $this->is_active,
        ];
    }
}
