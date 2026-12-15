import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Autosave formulir pendaftaran (docs/teknis/modul/03-formulir.md#autosave--melanjutkan).
 *
 * - Perubahan dikumpulkan lalu dikirim setelah jeda 1 detik (debounce).
 * - Selama belum terkirim, perubahan disimpan di localStorage. Jadi refresh,
 *   baterai habis, atau sinyal hilang tidak menghapus isian.
 * - Gagal kirim → coba lagi setelah 2 dtk, 5 dtk, 10 dtk, lalu saat online lagi.
 * - Tab ditutup/disembunyikan → sisa perubahan dikirim dengan fetch keepalive.
 */

export type AutosaveStatus =
    | 'idle'
    | 'pending'
    | 'saving'
    | 'saved'
    | 'retrying'
    | 'offline'
    | 'expired';

type Values = Record<string, unknown>;

type StoredPending = { values: Values; ts: number };

type Options = {
    url: string;
    storageKey: string;
    /** Field yang ditolak server (salah tipe), dengan pesannya. */
    onRejected?: (rejected: Record<string, string>) => void;
    /** Pendaftaran sudah dikirim (mis. dari perangkat lain): muat ulang halaman. */
    onLocked?: () => void;
};

const DEBOUNCE_MS = 1000;
const RETRY_DELAYS_MS = [2000, 5000, 10000];

/**
 * Perubahan yang belum terkirim dari kunjungan sebelumnya, jika lebih baru
 * dari data di server. Yang lebih lama dibuang (server sudah lebih baru).
 */
export function readPending(
    storageKey: string,
    serverUpdatedAt: string | null,
): Values {
    try {
        const raw = window.localStorage.getItem(storageKey);

        if (!raw) {
            return {};
        }

        const stored = JSON.parse(raw) as StoredPending;
        const serverTs = serverUpdatedAt ? Date.parse(serverUpdatedAt) : 0;

        if (stored.ts > serverTs && stored.values) {
            return stored.values;
        }

        window.localStorage.removeItem(storageKey);
    } catch {
        // localStorage tidak tersedia (mode privat) atau rusak: abaikan.
    }

    return {};
}

export function clearPending(storageKey: string): void {
    try {
        window.localStorage.removeItem(storageKey);
    } catch {
        // abaikan
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function request(url: string, values: Values, keepalive = false) {
    return fetch(url, {
        method: 'PATCH',
        keepalive,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(values),
    });
}

export function useAutosave({
    url,
    storageKey,
    onRejected,
    onLocked,
}: Options) {
    const [status, setStatus] = useState<AutosaveStatus>('idle');
    const [savedAt, setSavedAt] = useState<Date | null>(null);

    const pending = useRef<Values>({});
    const timer = useRef<number | undefined>(undefined);
    const attempt = useRef(0);
    const inflight = useRef<Promise<boolean> | null>(null);
    const callbacks = useRef({ onRejected, onLocked });

    useEffect(() => {
        callbacks.current = { onRejected, onLocked };
    });

    const persist = useCallback(() => {
        try {
            if (Object.keys(pending.current).length === 0) {
                window.localStorage.removeItem(storageKey);
            } else {
                window.localStorage.setItem(
                    storageKey,
                    JSON.stringify({
                        values: pending.current,
                        ts: Date.now(),
                    } satisfies StoredPending),
                );
            }
        } catch {
            // Penyimpanan penuh/tidak tersedia: tetap jalan, hanya tanpa cadangan.
        }
    }, [storageKey]);

    const send = useCallback(async (): Promise<boolean> => {
        window.clearTimeout(timer.current);

        const snapshot = { ...pending.current };

        if (Object.keys(snapshot).length === 0) {
            return true;
        }

        if (!navigator.onLine) {
            setStatus('offline');

            return false;
        }

        setStatus('saving');

        try {
            const response = await request(url, snapshot);

            if (response.status === 401 || response.status === 419) {
                // Sesi habis: perubahan tetap aman di localStorage.
                setStatus('expired');

                return false;
            }

            if (response.status === 403) {
                callbacks.current.onLocked?.();

                return false;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const body = (await response.json()) as {
                saved_at: string | null;
                rejected: Record<string, string>;
            };

            // Hapus hanya field yang nilainya tidak berubah lagi selama request.
            for (const [field, value] of Object.entries(snapshot)) {
                if (Object.is(pending.current[field], value)) {
                    delete pending.current[field];
                }
            }

            persist();
            attempt.current = 0;
            setSavedAt(body.saved_at ? new Date(body.saved_at) : new Date());
            setStatus(
                Object.keys(pending.current).length > 0 ? 'pending' : 'saved',
            );
            callbacks.current.onRejected?.(body.rejected ?? {});

            if (Object.keys(pending.current).length > 0) {
                timer.current = window.setTimeout(() => {
                    void send();
                }, DEBOUNCE_MS);
            }

            return true;
        } catch {
            if (!navigator.onLine) {
                setStatus('offline');

                return false;
            }

            setStatus('retrying');
            const delay = RETRY_DELAYS_MS[attempt.current];

            if (delay !== undefined) {
                attempt.current++;
                timer.current = window.setTimeout(() => {
                    void send();
                }, delay);
            }

            // Setelah 3x gagal, menunggu perubahan berikutnya atau event 'online'.
            return false;
        }
    }, [url, persist]);

    /** Kirim sekarang juga dan tunggu hasilnya (dipakai sebelum "Lanjut"). */
    const flush = useCallback(async (): Promise<boolean> => {
        if (inflight.current) {
            await inflight.current;
        }

        const promise = send();
        inflight.current = promise;

        try {
            return await promise;
        } finally {
            inflight.current = null;
        }
    }, [send]);

    const queue = useCallback(
        (changes: Values) => {
            Object.assign(pending.current, changes);
            persist();
            attempt.current = 0;
            setStatus('pending');
            window.clearTimeout(timer.current);
            timer.current = window.setTimeout(() => {
                void flush();
            }, DEBOUNCE_MS);
        },
        [persist, flush],
    );

    /** Field yang belum terkirim (untuk ditimpakan ke data server saat sinkron). */
    const pendingValues = useCallback(() => ({ ...pending.current }), []);

    /** Lupakan semua perubahan yang belum terkirim (mis. setelah dikirim final). */
    const reset = useCallback(() => {
        window.clearTimeout(timer.current);
        pending.current = {};
        clearPending(storageKey);
        setStatus('idle');
    }, [storageKey]);

    useEffect(() => {
        const sendBeforeLeaving = () => {
            if (Object.keys(pending.current).length > 0) {
                // Tidak ditunggu. localStorage tetap menyimpan cadangan
                // sampai request berikutnya berhasil.
                void request(url, pending.current, true).catch(() => {});
            }
        };
        const onVisibilityChange = () => {
            if (document.visibilityState === 'hidden') {
                sendBeforeLeaving();
            }
        };
        const retryWhenOnline = () => void flush();

        document.addEventListener('visibilitychange', onVisibilityChange);
        window.addEventListener('pagehide', sendBeforeLeaving);
        window.addEventListener('online', retryWhenOnline);

        return () => {
            document.removeEventListener(
                'visibilitychange',
                onVisibilityChange,
            );
            window.removeEventListener('pagehide', sendBeforeLeaving);
            window.removeEventListener('online', retryWhenOnline);
            window.clearTimeout(timer.current);
        };
    }, [url, flush]);

    return { status, savedAt, queue, flush, pendingValues, reset };
}
