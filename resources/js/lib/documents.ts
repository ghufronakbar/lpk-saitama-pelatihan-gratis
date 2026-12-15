import { xsrfToken } from '@/lib/http';
import type { DocumentSlot } from '@/types';

/**
 * Upload berkas (docs/teknis/modul/04-berkas.md). Semua pemeriksaan di sini
 * hanya untuk kenyamanan; keamanan sepenuhnya dicek ulang di server.
 */

export const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
export const ACCEPT = 'image/jpeg,image/png,application/pdf';

const MAX_SIDE = 2000;
const JPEG_QUALITY = 0.82;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'application/pdf'];
const ACCEPTED_EXTENSIONS = /\.(jpe?g|png|pdf)$/i;

export class UploadError extends Error {
    /** Pendaftaran sudah dikirim (403): halaman perlu dimuat ulang. */
    readonly locked: boolean;
    /** Gangguan jaringan/server: file yang sama boleh dicoba lagi. */
    readonly retryable: boolean;

    constructor(message: string, status: number) {
        super(message);
        this.locked = status === 403;
        this.retryable = status === 0 || status === 429 || status >= 500;
    }
}

export function isAccepted(file: File): boolean {
    // Sebagian pemilih file di Android tidak mengisi `type`; cek ekstensi.
    return file.type
        ? ACCEPTED_TYPES.includes(file.type)
        : ACCEPTED_EXTENSIONS.test(file.name);
}

export function isPdf(mimeOrFile: string | File): boolean {
    const mime = typeof mimeOrFile === 'string' ? mimeOrFile : mimeOrFile.type;

    return (
        mime === 'application/pdf' ||
        (typeof mimeOrFile !== 'string' && /\.pdf$/i.test(mimeOrFile.name))
    );
}

/** 1536000 → "1,5 MB" */
export function formatSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`;
}

/**
 * Perkecil foto (sisi terpanjang 2000 px, JPEG) supaya upload cepat di
 * sinyal lemah. Jika browser tidak bisa memproses, file asli yang dikirim.
 */
export async function compressImage(file: File): Promise<File> {
    if (isPdf(file)) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
        const scale = Math.min(
            1,
            MAX_SIDE / Math.max(bitmap.width, bitmap.height),
        );
        const width = Math.round(bitmap.width * scale);
        const height = Math.round(bitmap.height * scale);
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');

        if (!context) {
            bitmap.close();

            return file;
        }

        // PNG transparan diberi latar putih (sama seperti di server).
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, width, height);
        context.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY),
        );

        if (!blob || (scale === 1 && blob.size >= file.size)) {
            return file;
        }

        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', {
            type: 'image/jpeg',
        });
    } catch {
        return file;
    }
}

function errorMessage(status: number, body: unknown): string {
    const data = (body ?? {}) as {
        message?: string;
        errors?: Record<string, string[]>;
    };

    switch (status) {
        case 422:
            return data.errors?.file?.[0] ?? 'Berkas tidak bisa diterima.';
        case 403:
            return (
                data.message ??
                'Pendaftaran sudah dikirim dan tidak bisa diubah lagi.'
            );
        case 413:
            return 'Ukuran file maksimal 5 MB.';
        case 401:
        case 419:
            return 'Sesi berakhir. Muat ulang halaman, lalu masuk lagi.';
        case 429:
            return 'Terlalu banyak upload. Tunggu 1 menit, lalu coba lagi.';
        case 0:
            return 'Koneksi terputus. Periksa internet, lalu coba lagi.';
        default:
            return 'Upload gagal. Coba lagi beberapa saat lagi.';
    }
}

function parse(text: string): unknown {
    try {
        return JSON.parse(text);
    } catch {
        return null;
    }
}

/**
 * Kirim file dengan XMLHttpRequest (fetch belum punya progress upload).
 */
export function uploadDocument(
    url: string,
    file: File,
    onProgress: (percent: number) => void,
    signal: AbortSignal,
): Promise<DocumentSlot> {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        const body = new FormData();
        body.append('file', file);

        xhr.open('POST', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-XSRF-TOKEN', xsrfToken());
        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                onProgress(Math.round((event.loaded / event.total) * 100));
            }
        };
        xhr.onload = () => {
            const data = parse(xhr.responseText);

            if (xhr.status >= 200 && xhr.status < 300) {
                resolve((data as { document: DocumentSlot }).document);
            } else {
                reject(
                    new UploadError(errorMessage(xhr.status, data), xhr.status),
                );
            }
        };
        xhr.onerror = () => reject(new UploadError(errorMessage(0, null), 0));
        xhr.onabort = () =>
            reject(new DOMException('Dibatalkan', 'AbortError'));
        signal.addEventListener('abort', () => xhr.abort(), { once: true });
        xhr.send(body);
    });
}

export async function deleteDocument(url: string): Promise<DocumentSlot> {
    let response: Response;

    try {
        response = await fetch(url, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
        });
    } catch {
        throw new UploadError(errorMessage(0, null), 0);
    }

    const data = parse(await response.text());

    if (!response.ok) {
        throw new UploadError(
            errorMessage(response.status, data),
            response.status,
        );
    }

    return (data as { document: DocumentSlot }).document;
}
