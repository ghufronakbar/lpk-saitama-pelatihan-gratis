import { Head, Link } from '@inertiajs/react';
import { ArrowRight, UserRound, UsersRound } from 'lucide-react';
import type { ReactNode } from 'react';
import BarList from '@/components/admin/bar-list';
import DailyChart from '@/components/admin/daily-chart';
import StatusBadge, { STATUS_META } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/date';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import {
    index as applicationsIndex,
    show as applicationShow,
} from '@/routes/dashboard/applications';
import type {
    ApplicationRow,
    ApplicationStatus,
    CompositionItem,
    DailyTotal,
    DashboardStats,
} from '@/types';

type Props = {
    stats: DashboardStats;
    daily: DailyTotal[];
    education: CompositionItem[];
    gender: CompositionItem[];
    recent: ApplicationRow[];
};

const STATUS_TILES: { status: ApplicationStatus; label: string }[] = [
    { status: 'draft', label: 'Belum dikirim' },
    { status: 'submitted', label: 'Menunggu verifikasi' },
    { status: 'in_review', label: 'Sedang diproses' },
    { status: 'selection', label: 'Seleksi' },
    { status: 'accepted', label: 'Diterima' },
    { status: 'rejected', label: 'Tidak lolos' },
];

const number = new Intl.NumberFormat('id-ID');

export default function AdminDashboard({
    stats,
    daily,
    education,
    gender,
    recent,
}: Props) {
    const lastThirtyDays = daily.reduce((sum, day) => sum + day.total, 0);

    return (
        <>
            <Head title="Ringkasan" />

            <div className="grid gap-6 p-4 md:p-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Ringkasan
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {number.format(stats.sent)} pendaftaran sudah
                            dikirim dari {number.format(stats.participants)}{' '}
                            akun peserta.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={applicationsIndex()}>
                            <UsersRound />
                            Lihat pendaftar
                        </Link>
                    </Button>
                </header>

                <section
                    aria-label="Jumlah per status"
                    className="grid grid-cols-2 gap-3 sm:grid-cols-4 2xl:grid-cols-7"
                >
                    <Tile
                        label="Akun peserta"
                        value={stats.participants}
                        icon={<UserRound className="size-4" aria-hidden />}
                    />
                    {STATUS_TILES.map(({ status, label }) => {
                        const Icon = STATUS_META[status].icon;

                        return (
                            <Tile
                                key={status}
                                label={label}
                                value={stats.statuses[status]}
                                icon={
                                    <span
                                        className={cn(
                                            'flex size-6 items-center justify-center rounded-full',
                                            STATUS_META[status].tone,
                                        )}
                                    >
                                        <Icon
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                    </span>
                                }
                                href={applicationsIndex({
                                    query: { status },
                                })}
                                highlight={
                                    status === 'submitted' &&
                                    stats.statuses.submitted > 0
                                }
                            />
                        );
                    })}
                </section>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card
                        title="Pendaftaran terkirim per hari"
                        description={`${number.format(lastThirtyDays)} pendaftaran dalam 30 hari terakhir`}
                        className="lg:col-span-2"
                    >
                        <DailyChart data={daily} />
                    </Card>

                    <Card
                        title="Jenis kelamin"
                        description="Pendaftar yang sudah kirim"
                    >
                        <BarList items={gender} />
                    </Card>

                    <Card
                        title="Pendidikan terakhir"
                        description="Pendaftar yang sudah kirim"
                    >
                        <BarList items={education} />
                    </Card>

                    <Card
                        title="Pendaftar terbaru"
                        description="5 pendaftaran terakhir yang dikirim"
                        className="lg:col-span-2"
                        action={
                            <Button variant="ghost" size="sm" asChild>
                                <Link href={applicationsIndex()}>
                                    Semua
                                    <ArrowRight />
                                </Link>
                            </Button>
                        }
                    >
                        {recent.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Belum ada pendaftaran yang dikirim.
                            </p>
                        ) : (
                            <ul className="-mx-2 divide-y">
                                {recent.map((row) => (
                                    <li key={row.id}>
                                        <Link
                                            href={applicationShow(row.id)}
                                            className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-md px-2 py-2.5 hover:bg-muted"
                                        >
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate font-medium">
                                                    {row.name}
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {[
                                                        row.education,
                                                        row.age !== null
                                                            ? `${row.age} th`
                                                            : null,
                                                        formatDateTime(
                                                            row.submitted_at,
                                                        ),
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </span>
                                            <StatusBadge
                                                status={row.status}
                                                label={row.status_label}
                                            />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                </div>
            </div>
        </>
    );
}

function Tile({
    label,
    value,
    icon,
    href,
    highlight,
}: {
    label: string;
    value: number;
    icon: ReactNode;
    href?: ReturnType<typeof applicationsIndex>;
    highlight?: boolean;
}) {
    const body = (
        <>
            <span className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
                {label}
                {icon}
            </span>
            <span className="text-3xl font-semibold">
                {number.format(value)}
            </span>
        </>
    );
    const className = cn(
        'grid gap-2 rounded-xl border bg-card p-4',
        highlight && 'border-sun-500 ring-1 ring-sun-500/40',
    );

    return href ? (
        <Link
            href={href}
            className={cn(className, 'transition-colors hover:bg-muted/60')}
        >
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}

function Card({
    title,
    description,
    action,
    className,
    children,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            className={cn('rounded-xl border bg-card p-4 md:p-5', className)}
        >
            <header className="mb-4 flex items-start justify-between gap-2">
                <div>
                    <h2 className="font-semibold">{title}</h2>
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action}
            </header>
            {children}
        </section>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [{ title: 'Ringkasan', href: dashboard() }],
};
