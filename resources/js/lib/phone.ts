/**
 * Normalisasi nomor HP Indonesia — cermin dari App\Support\PhoneNumber (PHP).
 * Hanya untuk kenyamanan UI; server selalu menormalisasi ulang.
 * Aturan: docs/riset/04-normalisasi-validasi-data.md
 */
export const PHONE_PATTERN = /^08[1-9][0-9]{7,10}$/;

export function normalizePhone(input: string): string {
    const trimmed = input.trim();
    const hasPlus = trimmed.startsWith('+');
    const digits = trimmed.replace(/\D+/g, '');

    if (digits === '') {
        return '';
    }

    if (digits.startsWith('62')) {
        return `0${digits.slice(2)}`;
    }

    if (hasPlus) {
        return `+${digits}`;
    }

    if (digits.startsWith('8')) {
        return `0${digits}`;
    }

    return digits;
}

export function isValidPhone(normalized: string): boolean {
    return PHONE_PATTERN.test(normalized);
}

/** 081234567890 → https://wa.me/6281234567890 */
export function whatsAppUrl(normalized: string, text?: string): string {
    const international = normalized.startsWith('0')
        ? `62${normalized.slice(1)}`
        : normalized;
    const query = text ? `?text=${encodeURIComponent(text)}` : '';

    return `https://wa.me/${international}${query}`;
}

/** 082189948297 → 0821-8994-8297 (untuk ditampilkan). */
export function formatPhone(normalized: string): string {
    return normalized.replace(/^(\d{4})(\d{4})(\d+)$/, '$1-$2-$3');
}
