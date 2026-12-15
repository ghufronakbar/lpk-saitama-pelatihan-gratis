/**
 * Pemeriksaan lunak NIK, cermin dari App\Support\NikInspector (PHP).
 * Hasilnya hanya peringatan; tidak memblokir "Lanjut" atau "Kirim" (K-18).
 * Struktur NIK: PP KK CC DDMMYY SSSS. Untuk perempuan, DD ditambah 40.
 */
export const NIK_WARNINGS = {
    province: 'Kode provinsi pada NIK tidak dikenal. Mohon cek kembali NIK-mu.',
    invalidDate:
        'Bagian tanggal lahir pada NIK tidak valid. Mohon cek kembali NIK-mu.',
    birthDate:
        'Sepertinya NIK tidak sesuai dengan tanggal lahir. Mohon cek kembali.',
    gender: 'Sepertinya NIK tidak sesuai dengan jenis kelamin. Mohon cek kembali.',
} as const;

export function nikWarnings(
    nik: string,
    birthDate?: string,
    gender?: string,
): string[] {
    if (!/^\d{16}$/.test(nik)) {
        return [];
    }

    const warnings: string[] = [];
    const province = Number(nik.slice(0, 2));
    const day = Number(nik.slice(6, 8));
    const month = Number(nik.slice(8, 10));
    const year = nik.slice(10, 12);

    if (province < 11) {
        warnings.push(NIK_WARNINGS.province);
    }

    const dayIsValid = (day >= 1 && day <= 31) || (day >= 41 && day <= 71);

    if (!dayIsValid || month < 1 || month > 12) {
        return [...warnings, NIK_WARNINGS.invalidDate];
    }

    const isFemale = day > 40;
    const birthDay = isFemale ? day - 40 : day;
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(birthDate ?? '');

    if (
        match &&
        (Number(match[3]) !== birthDay ||
            Number(match[2]) !== month ||
            match[1].slice(2) !== year)
    ) {
        warnings.push(NIK_WARNINGS.birthDate);
    }

    if ((gender === 'L' || gender === 'P') && (gender === 'P') !== isFemale) {
        warnings.push(NIK_WARNINGS.gender);
    }

    return warnings;
}
