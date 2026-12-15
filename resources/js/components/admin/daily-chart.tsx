import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { niceTicks } from '@/lib/chart';
import { MONTHS } from '@/lib/date';
import type { DailyTotal } from '@/types';

const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

/** "2026-12-14" → "14 Des" */
function shortDate(value: string): string {
    const [, month, day] = value.split('-').map(Number);

    return `${day} ${MONTHS[month - 1].slice(0, 3)}`;
}

/** "2026-12-14" → "Senin, 14 Desember" */
function longDate(value: string): string {
    const [year, month, day] = value.split('-').map(Number);
    const weekday = DAYS[new Date(year, month - 1, day).getDay()];

    return `${weekday}, ${day} ${MONTHS[month - 1]}`;
}

/**
 * Grafik kolom satu seri: jumlah pendaftaran terkirim per hari.
 * Setiap kolom (seluruh tinggi area plot) adalah target hover/fokus untuk tooltip,
 * dan datanya juga tersedia sebagai tabel di bawah grafik.
 */
export default function DailyChart({ data }: { data: DailyTotal[] }) {
    const max = Math.max(0, ...data.map((day) => day.total));
    const ticks = niceTicks(max);
    const top = ticks[ticks.length - 1];
    // Label sumbu X: hari terakhir lalu mundur tiap 7 hari (tidak saling tumpuk).
    const labelled = new Set(
        data
            .map((_, index) => index)
            .filter((index) => (data.length - 1 - index) % 7 === 0),
    );

    return (
        <figure className="grid gap-3">
            {/* pt-2: ruang untuk label sumbu Y paling atas. */}
            <div className="flex h-52 gap-2 pt-2">
                {/* Sumbu Y */}
                <div className="relative w-6 shrink-0 text-right text-xs text-muted-foreground tabular-nums">
                    {ticks.map((tick) => (
                        <span
                            key={tick}
                            className="absolute right-0 -translate-y-1/2"
                            style={{ bottom: `${(tick / top) * 100}%` }}
                        >
                            {tick}
                        </span>
                    ))}
                </div>

                <div className="relative flex-1">
                    {ticks.map((tick) => (
                        <div
                            key={tick}
                            aria-hidden
                            className="absolute inset-x-0 border-t border-border"
                            style={{ bottom: `${(tick / top) * 100}%` }}
                        />
                    ))}

                    <div className="absolute inset-0 flex items-end gap-0.5">
                        {data.map((day) => (
                            <Tooltip key={day.date}>
                                <TooltipTrigger asChild>
                                    <button
                                        type="button"
                                        className="group flex h-full min-w-0 flex-1 items-end justify-center rounded-sm outline-none focus-visible:bg-muted"
                                        aria-label={`${longDate(day.date)}: ${day.total} pendaftar`}
                                    >
                                        <span
                                            className="w-full max-w-6 rounded-t-[4px] bg-chart-1 transition-opacity group-hover:opacity-75 group-focus-visible:opacity-75"
                                            style={{
                                                height: `${(day.total / top) * 100}%`,
                                            }}
                                        />
                                    </button>
                                </TooltipTrigger>
                                <TooltipContent side="top">
                                    <span className="block font-semibold">
                                        {day.total} pendaftar
                                    </span>
                                    <span className="block opacity-80">
                                        {longDate(day.date)}
                                    </span>
                                </TooltipContent>
                            </Tooltip>
                        ))}
                    </div>
                </div>
            </div>

            {/* Sumbu X */}
            <div className="ml-8 flex gap-0.5 text-xs text-muted-foreground">
                {data.map((day, index) => (
                    <span
                        key={day.date}
                        className="relative flex-1 whitespace-nowrap"
                    >
                        {labelled.has(index) && (
                            <span className="absolute left-1/2 -translate-x-1/2">
                                {shortDate(day.date)}
                            </span>
                        )}
                    </span>
                ))}
            </div>

            <details className="mt-3 text-sm">
                <summary className="cursor-pointer text-muted-foreground hover:text-foreground">
                    Lihat data sebagai tabel
                </summary>
                <div className="mt-2 max-h-60 overflow-y-auto rounded-md border">
                    <table className="w-full text-left">
                        <thead className="sticky top-0 bg-muted text-xs text-muted-foreground">
                            <tr>
                                <th className="px-3 py-1.5 font-medium">
                                    Tanggal
                                </th>
                                <th className="px-3 py-1.5 text-right font-medium">
                                    Pendaftar
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y tabular-nums">
                            {[...data].reverse().map((day) => (
                                <tr key={day.date}>
                                    <td className="px-3 py-1">
                                        {longDate(day.date)}
                                    </td>
                                    <td className="px-3 py-1 text-right">
                                        {day.total}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </details>
        </figure>
    );
}
