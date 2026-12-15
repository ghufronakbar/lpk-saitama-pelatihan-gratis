import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { percent } from '@/lib/chart';
import type { CompositionItem } from '@/types';

/**
 * Bar horizontal satu seri (komposisi). Nilai ditulis di ujung bar; tooltip
 * menambah persentase. Seluruh baris adalah target hover/fokus.
 */
export default function BarList({
    items,
    unit = 'pendaftar',
}: {
    items: CompositionItem[];
    unit?: string;
}) {
    const max = Math.max(1, ...items.map((item) => item.total));
    const total = items.reduce((sum, item) => sum + item.total, 0);

    return (
        <ul className="grid gap-1">
            {items.map((item) => (
                <li key={item.value}>
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <div
                                tabIndex={0}
                                aria-label={`${item.label}: ${item.total} ${unit} (${percent(item.total, total)})`}
                                className="group grid grid-cols-[5.5rem_1fr] items-center gap-3 rounded-sm py-0.5 text-sm outline-none focus-visible:bg-muted"
                            >
                                <span className="truncate text-muted-foreground">
                                    {item.label}
                                </span>
                                <span className="flex items-center gap-2">
                                    {item.total > 0 && (
                                        <span
                                            className="h-3.5 rounded-r-[4px] bg-chart-1 transition-opacity group-hover:opacity-75 group-focus-visible:opacity-75"
                                            style={{
                                                width: `${(item.total / max) * 85}%`,
                                            }}
                                        />
                                    )}
                                    <span className="tabular-nums">
                                        {item.total}
                                    </span>
                                </span>
                            </div>
                        </TooltipTrigger>
                        <TooltipContent side="top">
                            <span className="block font-semibold">
                                {item.total} {unit} ·{' '}
                                {percent(item.total, total)}
                            </span>
                            <span className="block opacity-80">
                                {item.label}
                            </span>
                        </TooltipContent>
                    </Tooltip>
                </li>
            ))}
        </ul>
    );
}
