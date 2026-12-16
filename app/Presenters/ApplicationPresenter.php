<?php

namespace App\Presenters;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Support\Region;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Mengubah Application menjadi props Inertia untuk halaman /form.
 * Bagian formData() dan documents() juga dipakai dashboard admin.
 */
final class ApplicationPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function page(Application $application): array
    {
        $application->loadMissing(['user.referral', 'selectionSchedule', 'documents', ...Application::REGION_RELATIONS]);

        return [
            'application' => [
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'current_step' => $application->current_step,
                'reference' => $application->referenceNumber(),
                'submitted_at' => $application->submitted_at?->toIso8601String(),
                'updated_at' => $application->updated_at?->toIso8601String(),
                'data' => self::formData($application),
            ],
            'documents' => self::documents($application),
            'options' => self::options($application),
            // Tempat & jadwal hanya ditampilkan selama peserta di tahap Seleksi (K-46).
            'selection' => $application->status === ApplicationStatus::Selection
                ? $application->selectionSchedule?->summary()
                : null,
        ];
    }

    /**
     * Pilihan dropdown + nama wilayah yang sudah dipilih (kode → nama), supaya
     * dropdown alamat dan ringkasan langsung tampil tanpa menunggu daftar wilayah.
     *
     * Referral akun ikut di sini karena ditampilkan read-only di Data akun & ringkasan (K-36).
     *
     * @return array{education: list<array{value: string, label: string}>, gender: list<array{value: string, label: string}>, regionNames: object, referral: array{id: int, name: string, code: string, is_active: bool}|null}
     */
    public static function options(Application $application): array
    {
        $application->loadMissing('user.referral');

        return [
            'education' => Education::options(),
            'gender' => Gender::options(),
            // Objek, bukan array: kosong tetap {} di JSON.
            'regionNames' => (object) self::regionNames($application),
            'referral' => $application->user->referral?->summary(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function regionNames(Application $application): array
    {
        $application->loadMissing(Application::REGION_RELATIONS);
        $names = [];

        foreach (Application::REGION_RELATIONS as $relation) {
            $region = $application->getRelationValue($relation);

            if ($region instanceof Model) {
                $names[(string) $region->getAttribute('code')] = Region::format((string) $region->getAttribute('name'));
            }
        }

        return $names;
    }

    /**
     * Nilai isian untuk input terkontrol di React: teks kosong = '', Ya/Tidak = bool|null.
     *
     * @return array<string, string|bool|null>
     */
    public static function formData(Application $application): array
    {
        $data = [];

        foreach (self::validationData($application) as $field => $value) {
            $data[$field] = match (true) {
                is_bool($value) => $value,
                $value === null => str_starts_with($field, 'has_') ? null : '',
                in_array($field, ['weight_kg', 'eye_minus', 'eye_cylinder', 'eye_plus'], true) => self::trimDecimal((string) $value),
                default => (string) $value,
            };
        }

        return $data;
    }

    /**
     * Nilai tersimpan dalam format input (tanggal Y-m-d, enum → value),
     * dipakai untuk validasi ulang saat "Kirim".
     *
     * @return array<string, mixed>
     */
    public static function validationData(Application $application): array
    {
        $data = [];

        foreach ([...Application::PERSONAL_FIELDS, ...Application::PHYSICAL_FIELDS, ...Application::DOCUMENT_FIELDS] as $field) {
            $data[$field] = match ($field) {
                'birth_date' => $application->birth_date?->toDateString(),
                'gender' => $application->gender?->value,
                'education' => $application->education?->value,
                default => $application->getAttribute($field),
            };
        }

        return $data;
    }

    /**
     * Lima slot berkas, urut sesuai DocumentType.
     *
     * @param  (Closure(ApplicationDocument): string)|null  $url  URL pratinjau; default rute milik peserta.
     * @return list<array<string, mixed>>
     */
    public static function documents(Application $application, ?Closure $url = null): array
    {
        $uploaded = $application->documents->keyBy(fn (ApplicationDocument $document) => $document->type->value);

        return array_map(
            fn (DocumentType $type) => self::documentSlot($type, $uploaded->get($type->value), $url),
            DocumentType::cases(),
        );
    }

    /**
     * @param  (Closure(ApplicationDocument): string)|null  $url
     * @return array{type: string, label: string, hint: string, file: array{name: string, mime: string, size: int, url: string}|null}
     */
    public static function documentSlot(DocumentType $type, ?ApplicationDocument $document, ?Closure $url = null): array
    {
        $url ??= fn (ApplicationDocument $document) => route('form.documents.show', [
            'type' => $document->type->value,
            // ?v= berubah saat berkas diganti, supaya pratinjau tidak memakai cache lama.
            'v' => $document->updated_at?->getTimestamp(),
        ], false);

        return [
            'type' => $type->value,
            'label' => $type->label(),
            'hint' => $type->hint(),
            'file' => $document === null ? null : [
                'name' => $document->original_name,
                'mime' => $document->mime,
                'size' => $document->size_bytes,
                'url' => $url($document),
            ],
        ];
    }

    /** Format tampilan Indonesia: "55.0" → "55", "1.50" → "1,5". */
    private static function trimDecimal(string $value): string
    {
        $trimmed = str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;

        return str_replace('.', ',', $trimmed);
    }
}
