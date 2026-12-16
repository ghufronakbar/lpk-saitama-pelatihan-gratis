import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import SelectionDialog from '@/components/admin/selection-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import { index as applicationsIndex } from '@/routes/dashboard/applications';
import {
    destroy,
    index as selectionsIndex,
} from '@/routes/dashboard/selections';
import type { SelectionScheduleRow } from '@/types';

type Props = {
    schedules: SelectionScheduleRow[];
    today: string;
};

const number = new Intl.NumberFormat('id-ID');

/** Kelola tempat + jadwal seleksi, dan berapa pendaftar di tiap jadwal. */
export default function SelectionsIndex({ schedules, today }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<SelectionScheduleRow | null>(null);
    const [deleting, setDeleting] = useState<SelectionScheduleRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const openForm = (schedule: SelectionScheduleRow | null) => {
        setEditing(schedule);
        setDialogOpen(true);
    };

    const confirmDelete = () => {
        if (!deleting) {
            return;
        }

        router.delete(destroy.url(deleting.id), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setDeleting(null);
            },
        });
    };

    return (
        <>
            <Head title="Seleksi" />

            <div className="grid gap-5 p-4 md:p-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div className="grid gap-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Seleksi
                        </h1>
                        <p className="max-w-prose text-sm text-muted-foreground">
                            Atur tempat dan jadwal seleksi di sini, lalu pilih
                            jadwalnya saat mengubah status pendaftar menjadi
                            Seleksi.
                        </p>
                    </div>
                    <Button onClick={() => openForm(null)}>
                        <Plus />
                        Tambah jadwal
                    </Button>
                </header>

                <div className="overflow-hidden rounded-xl border bg-card">
                    {schedules.length === 0 ? (
                        <EmptyState onAdd={() => openForm(null)} />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <Th>Tempat</Th>
                                        <Th className="hidden sm:table-cell">
                                            Tanggal
                                        </Th>
                                        <Th className="hidden sm:table-cell">
                                            Waktu
                                        </Th>
                                        <Th className="hidden lg:table-cell">
                                            Keterangan
                                        </Th>
                                        <Th className="text-right">Peserta</Th>
                                        <Th>
                                            <span className="sr-only">
                                                Aksi
                                            </span>
                                        </Th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {schedules.map((schedule) => (
                                        <Row
                                            key={schedule.id}
                                            schedule={schedule}
                                            onEdit={() => openForm(schedule)}
                                            onDelete={() =>
                                                setDeleting(schedule)
                                            }
                                        />
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                <p className="text-xs text-muted-foreground">
                    Jadwal yang sudah lewat tidak muncul lagi di pilihan. Jadwal
                    yang sudah dipakai pendaftar bisa diubah, tetapi tidak bisa
                    dihapus.
                </p>
            </div>

            <SelectionDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                schedule={editing}
                today={today}
            />

            <Dialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Hapus jadwal {deleting?.label}?
                        </DialogTitle>
                        <DialogDescription>
                            Belum ada pendaftar yang memakai jadwal ini. Jadwal
                            yang dihapus tidak bisa dikembalikan.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline" disabled={processing}>
                                Batal
                            </Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            onClick={confirmDelete}
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Ya, hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function Row({
    schedule,
    onEdit,
    onDelete,
}: {
    schedule: SelectionScheduleRow;
    onEdit: () => void;
    onDelete: () => void;
}) {
    const time = schedule.time?.replace(':', '.');

    return (
        <tr
            className={cn(
                'hover:bg-muted/40',
                schedule.is_past && 'text-muted-foreground',
            )}
        >
            <td className="max-w-64 px-3 py-3">
                <span className="font-medium break-words text-foreground">
                    {schedule.place}
                </span>
                {schedule.is_past && (
                    <span className="ml-2 inline-flex rounded-full bg-muted px-2 py-0.5 text-xs font-medium whitespace-nowrap">
                        Sudah lewat
                    </span>
                )}
                <span className="block text-xs sm:hidden">
                    {formatDate(schedule.date)}
                    {time && `, pukul ${time}`}
                </span>
                {schedule.description && (
                    <span className="mt-1 line-clamp-2 text-xs break-words whitespace-pre-line text-muted-foreground lg:hidden">
                        {schedule.description}
                    </span>
                )}
            </td>
            <td className="hidden px-3 py-3 whitespace-nowrap sm:table-cell">
                {formatDate(schedule.date)}
            </td>
            <td className="hidden px-3 py-3 tabular-nums sm:table-cell">
                {time ?? <span className="text-muted-foreground">—</span>}
            </td>
            <td className="hidden max-w-80 px-3 py-3 lg:table-cell">
                {schedule.description ? (
                    <span className="line-clamp-3 break-words whitespace-pre-line text-muted-foreground">
                        {schedule.description}
                    </span>
                ) : (
                    <span className="text-muted-foreground">—</span>
                )}
            </td>
            <td className="px-3 py-3 text-right tabular-nums">
                {schedule.applications_count > 0 ? (
                    <Link
                        href={applicationsIndex.url({
                            query: { seleksi: String(schedule.id) },
                        })}
                        className="font-medium text-foreground underline-offset-2 hover:underline"
                        aria-label={`Lihat ${schedule.applications_count} pendaftar di ${schedule.label}`}
                    >
                        {number.format(schedule.applications_count)}
                    </Link>
                ) : (
                    0
                )}
            </td>
            <td className="py-2 pr-2 pl-0">
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={onEdit}
                        className="px-2 xl:px-3"
                        aria-label={`Ubah ${schedule.label}`}
                        title="Ubah"
                    >
                        <Pencil />
                        <span className="hidden xl:inline">Ubah</span>
                    </Button>
                    {schedule.applications_count === 0 ? (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={onDelete}
                            className="px-2 text-destructive hover:text-destructive"
                            aria-label={`Hapus ${schedule.label}`}
                            title="Hapus"
                        >
                            <Trash2 />
                        </Button>
                    ) : (
                        // Sudah dipakai: tidak bisa dihapus. Ruangnya tetap disisakan
                        // supaya ikon aksi sejajar di semua baris.
                        <span aria-hidden className="w-9 shrink-0" />
                    )}
                </div>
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
        <th
            scope="col"
            className={cn(
                'px-3 py-2.5 font-medium whitespace-nowrap',
                className,
            )}
        >
            {children}
        </th>
    );
}

function EmptyState({ onAdd }: { onAdd: () => void }) {
    return (
        <div className="grid justify-items-center gap-2 px-4 py-12 text-center">
            <CalendarClock
                className="size-8 text-muted-foreground"
                aria-hidden
            />
            <p className="font-medium">Belum ada jadwal seleksi</p>
            <p className="max-w-sm text-sm text-muted-foreground">
                Tambahkan tempat dan tanggalnya dulu, supaya status pendaftar
                bisa diubah menjadi Seleksi.
            </p>
            <Button variant="outline" size="sm" onClick={onAdd}>
                <Plus />
                Tambah jadwal
            </Button>
        </div>
    );
}

SelectionsIndex.layout = {
    breadcrumbs: [{ title: 'Seleksi', href: selectionsIndex() }],
};
