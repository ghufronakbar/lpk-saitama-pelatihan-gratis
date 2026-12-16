import {
    CalendarClock,
    CircleCheck,
    CircleDashed,
    CircleX,
    Hourglass,
    SearchCheck,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ApplicationStatus } from '@/types';

/** Warna status selalu dipasangkan dengan ikon + label (tidak mengandalkan warna saja). */
export const STATUS_META: Record<
    ApplicationStatus,
    { icon: LucideIcon; tone: string }
> = {
    draft: {
        icon: CircleDashed,
        tone: 'bg-muted text-muted-foreground',
    },
    submitted: {
        icon: Hourglass,
        tone: 'bg-sun-100 text-navy-800 dark:bg-sun-400/15 dark:text-sun-300',
    },
    in_review: {
        icon: SearchCheck,
        tone: 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-300',
    },
    selection: {
        icon: CalendarClock,
        tone: 'bg-violet-100 text-violet-900 dark:bg-violet-950 dark:text-violet-300',
    },
    accepted: {
        icon: CircleCheck,
        tone: 'bg-green-100 text-green-900 dark:bg-green-950 dark:text-green-300',
    },
    rejected: {
        icon: CircleX,
        tone: 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-300',
    },
};

export default function StatusBadge({
    status,
    label,
    className,
}: {
    status: ApplicationStatus;
    label: string;
    className?: string;
}) {
    const { icon: Icon, tone } = STATUS_META[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                tone,
                className,
            )}
        >
            <Icon className="size-3.5 shrink-0" aria-hidden />
            {label}
        </span>
    );
}
