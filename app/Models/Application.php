<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\Education;
use App\Enums\Gender;
use Carbon\CarbonImmutable;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pendaftaran satu peserta (1 akun = 1 pendaftaran).
 *
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property ApplicationStatus $status
 * @property int $current_step
 * @property string|null $nik
 * @property string|null $birth_place
 * @property CarbonImmutable|null $birth_date
 * @property string|null $ktp_address
 * @property bool $domicile_same_as_ktp
 * @property string|null $domicile_address
 * @property Gender|null $gender
 * @property Education|null $education
 * @property int|null $height_cm
 * @property string|null $weight_kg
 * @property bool|null $has_scar_tattoo_piercing
 * @property string|null $scar_tattoo_piercing_note
 * @property bool|null $has_keloid
 * @property string|null $keloid_note
 * @property bool|null $has_scoliosis_xo_legs
 * @property string|null $scoliosis_xo_legs_note
 * @property bool|null $has_fracture_history
 * @property string|null $fracture_history_note
 * @property bool|null $has_eye_condition
 * @property string|null $eye_minus
 * @property string|null $eye_cylinder
 * @property string|null $eye_plus
 * @property bool|null $has_serious_disease
 * @property string|null $serious_disease_note
 * @property bool|null $has_asthma_tb
 * @property string|null $asthma_tb_note
 * @property CarbonImmutable|null $consent_at
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $status_changed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
// Hanya kolom isian peserta yang fillable. Status, langkah, dan waktu kirim
// diubah lewat forceFill di controller supaya tidak bisa disusupkan dari request.
#[Fillable([
    'nik', 'birth_place', 'birth_date', 'ktp_address', 'domicile_same_as_ktp', 'domicile_address', 'gender', 'education',
    'height_cm', 'weight_kg',
    'has_scar_tattoo_piercing', 'scar_tattoo_piercing_note',
    'has_keloid', 'keloid_note',
    'has_scoliosis_xo_legs', 'scoliosis_xo_legs_note',
    'has_fracture_history', 'fracture_history_note',
    'has_eye_condition', 'eye_minus', 'eye_cylinder', 'eye_plus',
    'has_serious_disease', 'serious_disease_note',
    'has_asthma_tb', 'asthma_tb_note',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory, HasUlids;

    public const PERSONAL_FIELDS = [
        'nik', 'birth_place', 'birth_date', 'ktp_address', 'domicile_same_as_ktp', 'domicile_address', 'gender', 'education',
    ];

    public const PHYSICAL_FIELDS = [
        'height_cm', 'weight_kg',
        'has_scar_tattoo_piercing', 'scar_tattoo_piercing_note',
        'has_keloid', 'keloid_note',
        'has_scoliosis_xo_legs', 'scoliosis_xo_legs_note',
        'has_fracture_history', 'fracture_history_note',
        'has_eye_condition', 'eye_minus', 'eye_cylinder', 'eye_plus',
        'has_serious_disease', 'serious_disease_note',
        'has_asthma_tb', 'asthma_tb_note',
    ];

    /** Langkah terakhir (Periksa & Kirim). */
    public const LAST_STEP = 4;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'current_step' => 1,
        'domicile_same_as_ktp' => false,
    ];

    /**
     * ULID disimpan di kolom `ulid`; primary key tetap `id` auto-increment.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /** URL dashboard memakai ULID, bukan ID berurutan (/dashboard/pendaftar/{ulid}). */
    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'current_step' => 'integer',
            'birth_date' => 'date',
            'domicile_same_as_ktp' => 'boolean',
            'gender' => Gender::class,
            'education' => Education::class,
            'height_cm' => 'integer',
            'weight_kg' => 'decimal:1',
            'has_scar_tattoo_piercing' => 'boolean',
            'has_keloid' => 'boolean',
            'has_scoliosis_xo_legs' => 'boolean',
            'has_fracture_history' => 'boolean',
            'has_eye_condition' => 'boolean',
            'eye_minus' => 'decimal:2',
            'eye_cylinder' => 'decimal:2',
            'eye_plus' => 'decimal:2',
            'has_serious_disease' => 'boolean',
            'has_asthma_tb' => 'boolean',
            'consent_at' => 'datetime',
            'submitted_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    /**
     * @return HasMany<ApplicationStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(ApplicationStatusLog::class);
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /**
     * Nomor pendaftaran untuk ditampilkan ke peserta & admin, mis. "PG-7QX2M4KD".
     * Diambil dari bagian acak ULID supaya tidak membocorkan urutan/jumlah pendaftar.
     */
    public function referenceNumber(): string
    {
        return 'PG-'.strtoupper(substr($this->ulid, -8));
    }

    /**
     * Jenis berkas yang belum diupload. Selalu dibaca dari database (bukan relasi
     * yang sudah dimuat) karena dipakai sebagai syarat "Lanjut" dan "Kirim".
     *
     * @return list<DocumentType>
     */
    public function missingDocumentTypes(): array
    {
        $uploaded = $this->documents()->toBase()->pluck('type')->all();

        return array_values(array_filter(
            DocumentType::cases(),
            fn (DocumentType $type) => ! in_array($type->value, $uploaded, true),
        ));
    }

    public function hasAllDocuments(): bool
    {
        return $this->missingDocumentTypes() === [];
    }
}
