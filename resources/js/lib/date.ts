export const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

/** "2003-05-12" → "12 Mei 2003" */
export function formatDate(value: string | null | undefined): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    if (!match) {
        return '';
    }

    return `${Number(match[3])} ${MONTHS[Number(match[2]) - 1]} ${match[1]}`;
}

/** ISO datetime → "15 Desember 2026, 10.32" (zona waktu perangkat). */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(new Date(value));
}

/** ISO datetime → "15 Des 2026, 10.32" (untuk tabel). */
export function formatDateTimeShort(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

/** ISO datetime → "10.32" */
export function formatTime(value: Date | string): string {
    return new Intl.DateTimeFormat('id-ID', { timeStyle: 'short' }).format(
        new Date(value),
    );
}

/** Usia penuh (tahun) per hari ini, atau null jika tanggal belum lengkap. */
export function ageFrom(value: string): number | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

    if (!match) {
        return null;
    }

    const today = new Date();
    const [year, month, day] = [
        Number(match[1]),
        Number(match[2]),
        Number(match[3]),
    ];
    let age = today.getFullYear() - year;

    if (
        today.getMonth() + 1 < month ||
        (today.getMonth() + 1 === month && today.getDate() < day)
    ) {
        age--;
    }

    return age;
}
