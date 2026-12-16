import { Head, Link, router } from '@inertiajs/react';
import { ChevronRight, Download, MessageCircle, SearchX } from 'lucide-react';
import { useState } from 'react';
import ApplicationFilters, {
    filterQuery,
} from '@/components/admin/application-filters';
import Pagination from '@/components/admin/pagination';
import StatusBadge from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTimeShort } from '@/lib/date';
import { formatPhone } from '@/lib/phone';
import { cn } from '@/lib/utils';
import {
    exportMethod,
    index as applicationsIndex,
    show as applicationShow,
} from '@/routes/dashboard/applications';
import type {
    ApplicationFilterOptions,
    ApplicationFilterValues,
    ApplicationRow,
    Paginated,
} from '@/types';

type Props = {
    applications: Paginated<ApplicationRow>;
    filters: ApplicationFilterValues;
    filtered: boolean;
    options: ApplicationFilterOptions;
};

const number = new Intl.NumberFormat('id-ID');

export default function ApplicationsIndex({
    applications,
    filters,
    filtered,
    options,
}: Props) {
    const [loading, setLoading] = useState(false);

    const applyFilters = (next: Partial<ApplicationFilterValues>) => {
        router.get(
            applicationsIndex.url({
                query: filterQuery({ ...filters, ...next }),
            }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    return (
        <>
            <Head title="Pendaftar" />

            <div className="grid gap-5 p-4 md:p-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Pendaftar
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {number.format(applications.total)} pendaftar
                            {filtered ? ' sesuai filter' : ' sudah mengirim'}
                        </p>
                    </div>
                    <Button
                        asChild
                        variant="outline"
                        disabled={applications.total === 0}
                    >
                        {/* Unduhan file biasa (bukan kunjungan Inertia), memakai filter yang sama. */}
                        <a
                            href={exportMethod.url({
                                query: filterQuery(filters),
                            })}
                            aria-disabled={applications.total === 0}
                            className={cn(
                                applications.total === 0 &&
                                    'pointer-events-none opacity-50',
                            )}
                        >
                            <Download />
                            Export Excel
                        </a>
                    </Button>
                </header>

                <ApplicationFilters
                    values={filters}
                    options={options}
                    filtered={filtered}
                    onChange={applyFilters}
                />

                <div
                    className={cn(
                        'overflow-hidden rounded-xl border bg-card transition-opacity',
                        loading && 'opacity-60',
                    )}
                    aria-busy={loading}
                >
                    {applications.data.length === 0 ? (
                        <EmptyState
                            filtered={filtered}
                            onReset={() => router.get(applicationsIndex.url())}
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <Th>Nama</Th>
                                        <Th>No. WhatsApp</Th>
                                        <Th className="hidden md:table-cell">
                                            Pendidikan
                                        </Th>
                                        <Th className="hidden md:table-cell">
                                            JK
                                        </Th>
                                        <Th className="hidden text-right md:table-cell">
                                            Usia
                                        </Th>
                                        <Th className="hidden sm:table-cell">
                                            Status
                                        </Th>
                                        <Th className="hidden xl:table-cell">
                                            Referral
                                        </Th>
                                        <Th className="hidden lg:table-cell">
                                            Dikirim
                                        </Th>
                                        <Th className="hidden sm:table-cell">
                                            <span className="sr-only">
                                                Aksi
                                            </span>
                                        </Th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {applications.data.map((row) => (
                                        <Row key={row.id} row={row} />
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                <Pagination page={applications} noun="pendaftar" />
            </div>
        </>
    );
}

function Row({ row }: { row: ApplicationRow }) {
    const details = [
        row.education,
        row.gender,
        row.age !== null ? `${row.age} th` : null,
    ].filter(Boolean);

    return (
        <tr className="hover:bg-muted/40">
            <td className="max-w-56 px-3 py-3">
                <Link
                    href={applicationShow(row.id)}
                    className="block truncate font-medium hover:underline"
                >
                    {row.name}
                </Link>
                <span className="block font-mono text-xs text-muted-foreground">
                    {row.reference}
                </span>
                {details.length > 0 && (
                    <span className="block text-xs text-muted-foreground md:hidden">
                        {details.join(' · ')}
                    </span>
                )}
                {/* Di HP status tampil di bawah nama (kolomnya disembunyikan). */}
                <StatusBadge
                    status={row.status}
                    label={row.status_label}
                    className="mt-1 sm:hidden"
                />
                <SelectionLabel row={row} className="sm:hidden" />
            </td>
            <td className="px-3 py-3 whitespace-nowrap">
                {row.phone && row.whatsapp_url ? (
                    <a
                        href={row.whatsapp_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 rounded-md py-1 tabular-nums hover:text-green-700 dark:hover:text-green-400"
                        aria-label={`Chat WhatsApp ${row.name} (${formatPhone(row.phone)})`}
                    >
                        <MessageCircle className="size-4 text-green-600 dark:text-green-400" />
                        {formatPhone(row.phone)}
                    </a>
                ) : (
                    <span className="text-muted-foreground">—</span>
                )}
            </td>
            <td className="hidden px-3 py-3 md:table-cell">
                {row.education ?? <Empty />}
            </td>
            <td className="hidden px-3 py-3 md:table-cell">
                {row.gender ?? <Empty />}
            </td>
            <td className="hidden px-3 py-3 text-right tabular-nums md:table-cell">
                {row.age ?? <Empty />}
            </td>
            <td className="hidden px-3 py-3 sm:table-cell">
                <StatusBadge status={row.status} label={row.status_label} />
                <SelectionLabel row={row} />
            </td>
            <td className="hidden px-3 py-3 font-mono text-xs tracking-wider xl:table-cell">
                {row.referral_code ?? <Empty />}
            </td>
            <td className="hidden px-3 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                {row.submitted_at ? formatDateTimeShort(row.submitted_at) : '—'}
            </td>
            <td className="hidden px-2 py-3 text-right sm:table-cell">
                <Button variant="ghost" size="sm" asChild>
                    <Link
                        href={applicationShow(row.id)}
                        aria-label={`Detail ${row.name}`}
                    >
                        Detail
                        <ChevronRight />
                    </Link>
                </Button>
            </td>
        </tr>
    );
}

function Th({
    className,
    children,
}: {
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <th scope="col" className={cn('px-3 py-2.5 font-medium', className)}>
            {children}
        </th>
    );
}

/** Jadwal seleksi di bawah status, jika sudah dipilih admin. */
function SelectionLabel({
    row,
    className,
}: {
    row: ApplicationRow;
    className?: string;
}) {
    return row.selection ? (
        <span
            className={cn(
                'mt-1 block max-w-52 text-xs text-pretty text-muted-foreground lg:min-w-44',
                className,
            )}
        >
            {row.selection}
        </span>
    ) : null;
}

function Empty() {
    return <span className="text-muted-foreground">—</span>;
}

function EmptyState({
    filtered,
    onReset,
}: {
    filtered: boolean;
    onReset: () => void;
}) {
    return (
        <div className="grid justify-items-center gap-2 px-4 py-12 text-center">
            <SearchX className="size-8 text-muted-foreground" aria-hidden />
            <p className="font-medium">
                {filtered
                    ? 'Tidak ada pendaftar yang cocok'
                    : 'Belum ada pendaftar yang mengirim'}
            </p>
            {filtered && (
                <>
                    <p className="text-sm text-muted-foreground">
                        Coba kata kunci lain atau longgarkan filter.
                    </p>
                    <Button variant="outline" size="sm" onClick={onReset}>
                        Reset filter
                    </Button>
                </>
            )}
        </div>
    );
}

ApplicationsIndex.layout = {
    breadcrumbs: [{ title: 'Pendaftar', href: applicationsIndex() }],
};
