import { useEffect, useState } from 'react';
import { regions as regionsRoute } from '@/routes/form';

/**
 * Data wilayah untuk dropdown alamat (K-29), dari /form/wilayah/{kode induk}.
 * Tanpa kode induk = daftar provinsi.
 */

export type Region = { code: string; name: string };

export type RegionStatus = 'idle' | 'loading' | 'ready' | 'error';

// Satu permintaan per kode induk selama halaman terbuka. Browser juga
// menyimpan respons sehari (Cache-Control dari server).
const cache = new Map<string, Promise<Region[]>>();

export function fetchRegions(parent: string | null): Promise<Region[]> {
    const key = parent ?? '';
    const cached = cache.get(key);

    if (cached) {
        return cached;
    }

    const request = fetch(regionsRoute.url(parent ?? undefined), {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    }).then((response) => {
        if (!response.ok) {
            throw new Error(`Gagal memuat wilayah (${response.status})`);
        }

        return response.json() as Promise<Region[]>;
    });

    // Gagal (sinyal hilang, dsb.): jangan disimpan, supaya "Coba lagi" meminta ulang.
    request.catch(() => cache.delete(key));
    cache.set(key, request);

    return request;
}

type Loaded =
    | { key: string; options: Region[]; failed: false }
    | { key: string; options: []; failed: true };

/**
 * Daftar wilayah di bawah `parent`. `enabled` false (induk belum dipilih)
 * → status "idle" tanpa permintaan.
 */
export function useRegions(parent: string | null, enabled: boolean) {
    const [attempt, setAttempt] = useState(0);
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const key = `${parent ?? ''}#${attempt}`;

    useEffect(() => {
        if (!enabled) {
            return;
        }

        let active = true;

        fetchRegions(parent).then(
            (options) => {
                if (active) {
                    setLoaded({ key, options, failed: false });
                }
            },
            () => {
                if (active) {
                    setLoaded({ key, options: [], failed: true });
                }
            },
        );

        return () => {
            active = false;
        };
    }, [enabled, key, parent]);

    let status: RegionStatus = 'idle';

    if (enabled) {
        status =
            loaded?.key !== key ? 'loading' : loaded.failed ? 'error' : 'ready';
    }

    return {
        status,
        options: enabled && loaded?.key === key ? loaded.options : [],
        retry: () => setAttempt((value) => value + 1),
    };
}
