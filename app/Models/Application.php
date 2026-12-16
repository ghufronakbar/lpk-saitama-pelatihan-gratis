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
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Models\Village;

/**
 * Pendaftaran satu peserta (1 akun = 1 pendaftaran).
 *
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property ApplicationStatus $status
 * @property int|null $selection_schedule_id Jadwal seleksi yang dipilih admin (K-45).
 * @property int $current_step
 * @property string|null $nik
 * @property string|null $birth_place
 * @property CarbonImmutable|null $birth_date
 * @property string|null $ktp_province_code
 * @property string|null $ktp_city_code
 * @property string|null $ktp_district_code
 * @property string|null $ktp_village_code
 * @property string|null $ktp_rt
 * @property string|null $ktp_rw
 * @property string|null $ktp_address Detail alamat KTP: jalan, dusun, nomor rumah.
 * @property bool $domicile_same_as_ktp
 * @property string|null $domicile_province_code
 * @property string|null $domicile_city_code
 * @property string|null $domicile_district_code
 * @property string|null $domicile_village_code
 * @property string|null $domicile_rt
 * @property string|null $domicile_rw
 * @property string|null $domicile_address Detail alamat domisili.
 * @property Gender|null $gender
 * @property Education|null $education
 * @property string|null $school_name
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
 * @property string|null $bpjs_number
 * @property CarbonImmutable|null $consent_at
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $status_changed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read SelectionSchedule|null $selectionSchedule
 * @property-read Province|null $ktpProvince
 * @property-read City|null $ktpCity
 * @property-read District|null $ktpDistrict
 * @property-read Village|null $ktpVillage
 * @property-read Province|null $domicileProvince
 * @property-read City|null $domicileCity
 * @property-read District|null $domicileDistrict
 * @property-read Village|null $domicileVillage
 */
// Hanya kolom isian peserta yang fillable. Status, jadwal seleksi, langkah, dan waktu kirim
// diubah lewat forceFill di controller supaya tidak bisa disusupkan dari request.
#[Fillable([
    'nik', 'birth_place', 'birth_date', 'gender', 'education', 'school_name',
    'ktp_province_code', 'ktp_city_code', 'ktp_district_code', 'ktp_village_code', 'ktp_rt', 'ktp_rw', 'ktp_address',
    'domicile_same_as_ktp',
    'domicile_province_code', 'domicile_city_code', 'domicile_district_code', 'domicile_village_code', 'domicile_rt', 'domicile_rw', 'domicile_address',
    'height_cm', 'weight_kg',
    'has_scar_tattoo_piercing', 'scar_tattoo_piercing_note',
    'has_keloid', 'keloid_note',
    'has_scoliosis_xo_legs', 'scoliosis_xo_legs_note',
    'has_fracture_history', 'fracture_history_note',
    'has_eye_condition', 'eye_minus', 'eye_cylinder', 'eye_plus',
    'has_serious_disease', 'serious_disease_note',
    'has_asthma_tb', 'asthma_tb_note',
    'bpjs_number',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory, HasUlids;

    public const PERSONAL_FIELDS = [
        'nik', 'birth_place', 'birth_date', 'gender', 'education', 'school_name',
        'ktp_province_code', 'ktp_city_code', 'ktp_district_code', 'ktp_village_code', 'ktp_rt', 'ktp_rw', 'ktp_address',
        'domicile_same_as_ktp',
        'domicile_province_code', 'domicile_city_code', 'domicile_district_code', 'domicile_village_code', 'domicile_rt', 'domicile_rw', 'domicile_address',
    ];

    /** Kolom alamat domisili (tanpa awalan), disalin dari KTP jika "Sama dengan alamat KTP". */
    public const ADDRESS_PARTS = ['province_code', 'city_code', 'district_code', 'village_code', 'rt', 'rw', 'address'];

    /** Isian di langkah Berkas selain file (K-31). */
    public const DOCUMENT_FIELDS = ['bpjs_number'];

    /** Relasi nama wilayah; muat sekaligus (eager load) untuk daftar & export. */
    public const REGION_RELATIONS = [
        'ktpProvince', 'ktpCity', 'ktpDistrict', 'ktpVillage',
        'domicileProvince', 'domicileCity', 'domicileDistrict', 'domicileVillage',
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
     * @return BelongsTo<SelectionSchedule, $this>
     */
    public function selectionSchedule(): BelongsTo
    {
        return $this->belongsTo(SelectionSchedule::class);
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

    /**
     * @return BelongsTo<Province, $this>
     */
    public function ktpProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'ktp_province_code', 'code');
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function ktpCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'ktp_city_code', 'code');
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function ktpDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'ktp_district_code', 'code');
    }

    /**
     * @return BelongsTo<Village, $this>
     */
    public function ktpVillage(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'ktp_village_code', 'code');
    }

    /**
     * @return BelongsTo<Province, $this>
     */
    public function domicileProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'domicile_province_code', 'code');
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function domicileCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'domicile_city_code', 'code');
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function domicileDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'domicile_district_code', 'code');
    }

    /**
     * @return BelongsTo<Village, $this>
     */
    public function domicileVillage(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'domicile_village_code', 'code');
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
