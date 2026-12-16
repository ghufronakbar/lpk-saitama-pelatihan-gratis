<?php

namespace App\Presenters;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusLog;
use App\Models\Referral;
use App\Models\SelectionSchedule;
use App\Support\NikInspector;
use App\Support\PhoneNumber;
use App\Support\SelectableSchedule;

/**
 * Props Inertia untuk dashboard admin (docs/teknis/modul/05-dashboard-admin.md).
 */
final class AdminApplicationPresenter
{
    /** Rentang IMT yang dianggap wajar untuk peringatan (info saja, bukan syarat). */
    public const BMI_MIN = 17.0;

    public const BMI_MAX = 30.0;

    /**
     * Satu baris tabel pendaftar. Relasi `user.referral` dan `selectionSchedule` harus sudah dimuat.
     *
     * @return array<string, mixed>
     */
    public static function row(Application $application): array
    {
        $user = $application->user;

        return [
            'id' => $application->ulid,
            'reference' => $application->referenceNumber(),
            'name' => $user->name,
            'phone' => $user->phone,
            'whatsapp_url' => $user->phone ? PhoneNumber::whatsAppUrl($user->phone) : null,
            'education' => $application->education?->label(),
            'gender' => $application->gender?->value,
            'age' => $application->birth_date?->age,
            'status' => $application->status->value,
            'status_label' => $application->status->label(),
            'submitted_at' => $application->submitted_at?->toIso8601String(),
            'created_at' => $application->created_at?->toIso8601String(),
            'referral_code' => $user->referral?->code,
            'selection' => $application->selectionSchedule?->label(),
        ];
    }

    /**
     * Halaman detail. Data ditampilkan read-only (K-08).
     *
     * @return array<string, mixed>
     */
    public static function detail(Application $application): array
    {
        $application->loadMissing(['user.referral', 'selectionSchedule', 'documents', 'statusLogs.changedBy', ...Application::REGION_RELATIONS]);
        $user = $application->user;

        return [
            'application' => [
                'id' => $application->ulid,
                'reference' => $application->referenceNumber(),
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'current_step' => $application->current_step,
                'submitted_at' => $application->submitted_at?->toIso8601String(),
                'status_changed_at' => $application->status_changed_at?->toIso8601String(),
                'created_at' => $application->created_at?->toIso8601String(),
                'updated_at' => $application->updated_at?->toIso8601String(),
                'age' => $application->birth_date?->age,
                'data' => ApplicationPresenter::formData($application),
            ],
            'applicant' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp_url' => $user->phone ? PhoneNumber::whatsAppUrl($user->phone) : null,
                'registered_at' => $user->created_at?->toIso8601String(),
            ],
            'documents' => ApplicationPresenter::documents(
                $application,
                fn (ApplicationDocument $document) => route('dashboard.applications.documents.show', [
                    'application' => $application->ulid,
                    'type' => $document->type->value,
                    'v' => $document->updated_at?->getTimestamp(),
                ], false),
            ),
            'options' => ApplicationPresenter::options($application),
            'warnings' => self::warnings($application),
            'transitions' => array_map(
                fn (ApplicationStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                $application->status->adminTransitions(),
            ),
            'logs' => $application->statusLogs
                ->sortByDesc(fn (ApplicationStatusLog $log) => [$log->created_at?->getTimestamp(), $log->id])
                ->values()
                ->map(fn (ApplicationStatusLog $log) => [
                    'id' => $log->id,
                    'at' => $log->created_at?->toIso8601String(),
                    'from_label' => $log->from_status?->label(),
                    'to' => $log->to_status->value,
                    'to_label' => $log->to_status->label(),
                    'selection' => $log->selection_label,
                    'by' => $log->changedBy === null ? null : $log->changedBy->name,
                    'by_participant' => $log->changed_by !== null && $log->changed_by === $application->user_id,
                    'note' => $log->note,
                ])
                ->all(),
            // Semua referral, termasuk nonaktif: admin boleh memilih yang mana saja (K-37).
            'referrals' => self::referralChoices(),
            'selection' => $application->selectionSchedule?->summary(),
            // Jadwal yang belum lewat + jadwal pendaftar ini sendiri (K-45).
            'schedules' => array_map(
                fn (SelectionSchedule $schedule) => $schedule->summary(),
                SelectableSchedule::for($application),
            ),
        ];
    }

    /**
     * Pilihan referral untuk filter & ubah referral. Aktif dulu, lalu nama.
     *
     * @return list<array{id: int, name: string, code: string, is_active: bool}>
     */
    public static function referralChoices(): array
    {
        return array_values(Referral::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Referral $referral) => $referral->summary())
            ->all());
    }

    /**
     * Peringatan otomatis untuk admin: NIK tidak cocok (K-18) dan IMT di luar rentang.
     * Hanya informasi, tidak memengaruhi status.
     *
     * @return list<string>
     */
    public static function warnings(Application $application): array
    {
        $warnings = array_map(fn (string $warning) => match ($warning) {
            NikInspector::PROVINCE => 'Kode provinsi pada NIK tidak dikenal.',
            NikInspector::INVALID_DATE => 'Bagian tanggal lahir pada NIK tidak valid.',
            NikInspector::BIRTH_DATE_MISMATCH => 'NIK tidak cocok dengan tanggal lahir.',
            NikInspector::GENDER_MISMATCH => 'NIK tidak cocok dengan jenis kelamin.',
            default => $warning,
        }, NikInspector::warnings($application->nik, $application->birth_date, $application->gender));

        $bmi = self::bmi($application);

        if ($bmi !== null && ($bmi < self::BMI_MIN || $bmi > self::BMI_MAX)) {
            $warnings[] = sprintf(
                'IMT %s, di luar rentang %d–%d.',
                str_replace('.', ',', (string) $bmi),
                self::BMI_MIN,
                self::BMI_MAX,
            );
        }

        return $warnings;
    }

    /** Indeks massa tubuh, 1 desimal. Null jika TB/BB belum diisi. */
    public static function bmi(Application $application): ?float
    {
        if (! $application->height_cm || ! $application->weight_kg) {
            return null;
        }

        $meters = $application->height_cm / 100;

        return round((float) $application->weight_kg / ($meters * $meters), 1);
    }
}
