<?php

namespace App\Enums;

/** Jenis berkas. Semua wajib (K-04). Detail: docs/teknis/modul/04-berkas.md. */
enum DocumentType: string
{
    case Ktp = 'ktp';
    case Kk = 'kk';
    case Akta = 'akta';
    case Bpjs = 'bpjs';
    case Ijazah = 'ijazah';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP',
            self::Kk => 'Kartu Keluarga',
            self::Akta => 'Akta Kelahiran',
            self::Bpjs => 'Kartu BPJS Kesehatan',
            self::Ijazah => 'Ijazah Pendidikan Terakhir',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Ktp => 'Foto KTP asli, seluruh sisi terlihat, tidak silau.',
            self::Kk => 'Seluruh halaman KK terbaca, termasuk namamu.',
            self::Akta => 'Halaman yang memuat nama dan tanggal lahir.',
            self::Bpjs => 'Kartu fisik atau tangkapan layar aplikasi Mobile JKN.',
            self::Ijazah => 'Sesuai pendidikan terakhir yang kamu pilih.',
        };
    }
}
