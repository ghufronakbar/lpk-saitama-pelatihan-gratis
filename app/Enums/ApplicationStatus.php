<?php

namespace App\Enums;

/**
 * Status pendaftaran. Transisi: docs/teknis/02-database.md#transisi-status.
 */
enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case Selection = 'selection';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Belum Dikirim',
            self::Submitted => 'Menunggu Verifikasi',
            self::InReview => 'Sedang Diproses',
            self::Selection => 'Seleksi',
            self::Accepted => 'Diterima',
            self::Rejected => 'Tidak Lolos',
        };
    }

    /** Hanya draft yang boleh diubah peserta (K-09). */
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            // Seleksi tidak wajib: admin tetap bisa langsung menerima atau menolak (K-45).
            self::Submitted => [self::InReview, self::Selection, self::Accepted, self::Rejected],
            self::InReview => [self::Selection, self::Accepted, self::Rejected],
            self::Selection => [self::Accepted, self::Rejected, self::InReview],
            // Koreksi oleh admin. Kembali ke draft belum didukung (Q-07).
            self::Accepted, self::Rejected => [self::InReview],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /**
     * Status tujuan yang boleh dipilih admin. Draft → submitted hanya lewat
     * tombol "Kirim" milik peserta (ada persetujuan & cek kelengkapan).
     *
     * @return list<self>
     */
    public function adminTransitions(): array
    {
        return $this === self::Draft ? [] : $this->allowedTransitions();
    }

    public function adminCanTransitionTo(self $to): bool
    {
        return in_array($to, $this->adminTransitions(), true);
    }
}
