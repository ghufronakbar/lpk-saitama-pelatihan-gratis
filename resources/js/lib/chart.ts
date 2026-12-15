/**
 * Skala sumbu Y yang "rapi" (0, 2, 4, 6…), maksimal 5 garis.
 * Contoh: max 7 → [0, 2, 4, 6, 8].
 */
export function niceTicks(max: number): number[] {
    if (max <= 4) {
        return [0, 1, 2, 3, 4].slice(0, Math.max(2, max + 1));
    }

    const rough = max / 4;
    const magnitude = 10 ** Math.floor(Math.log10(rough));
    const step =
        [1, 2, 5, 10]
            .map((factor) => factor * magnitude)
            .find((candidate) => candidate >= rough) ?? 10 * magnitude;
    const ticks: number[] = [];

    for (let tick = 0; tick < max + step; tick += step) {
        ticks.push(tick);
    }

    return ticks;
}

/** Persentase bulat untuk tooltip/tabel ("12%"). */
export function percent(value: number, total: number): string {
    return total > 0 ? `${Math.round((value / total) * 100)}%` : '0%';
}
