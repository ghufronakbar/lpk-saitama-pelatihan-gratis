import { Form } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { describedBy, Field, Textarea } from '@/components/form/fields';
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
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { store, update } from '@/routes/dashboard/selections';
import type { SelectionScheduleRow } from '@/types';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Kosong = tambah jadwal baru. */
    schedule: SelectionScheduleRow | null;
    /** Tanggal hari ini di server, "2026-12-16". */
    today: string;
};

/** Tambah / ubah jadwal seleksi: tempat, tanggal, waktu, keterangan (K-44). */
export default function SelectionDialog({
    open,
    onOpenChange,
    schedule,
    today,
}: Props) {
    const editing = schedule !== null;
    const action = editing ? update.form(schedule.id) : store.form();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {editing
                            ? 'Ubah jadwal seleksi'
                            : 'Tambah jadwal seleksi'}
                    </DialogTitle>
                    <DialogDescription>
                        Semua isian ini terlihat oleh peserta yang memakai
                        jadwal ini.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    // Remount saat berganti jadwal supaya nilai awal ikut berganti.
                    key={schedule?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    disableWhileProcessing
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field
                                id="selection-place"
                                label="Tempat"
                                error={errors.place}
                            >
                                <Input
                                    id="selection-place"
                                    name="place"
                                    required
                                    autoFocus
                                    maxLength={100}
                                    autoComplete="off"
                                    defaultValue={schedule?.place}
                                    placeholder="Mis. Magelang"
                                    {...describedBy(
                                        'selection-place',
                                        errors.place,
                                    )}
                                />
                            </Field>

                            <div className="grid gap-5 sm:grid-cols-2 sm:gap-3">
                                <Field
                                    id="selection-date"
                                    label="Tanggal"
                                    error={errors.date}
                                >
                                    <Input
                                        id="selection-date"
                                        name="date"
                                        type="date"
                                        required
                                        // Jadwal lama boleh disimpan ulang dengan tanggalnya sendiri.
                                        min={
                                            schedule?.is_past
                                                ? schedule.date
                                                : today
                                        }
                                        defaultValue={schedule?.date}
                                        {...describedBy(
                                            'selection-date',
                                            errors.date,
                                        )}
                                    />
                                </Field>

                                <Field
                                    id="selection-time"
                                    label="Waktu"
                                    optional
                                    error={errors.time}
                                >
                                    <Input
                                        id="selection-time"
                                        name="time"
                                        type="time"
                                        defaultValue={schedule?.time ?? ''}
                                        {...describedBy(
                                            'selection-time',
                                            errors.time,
                                        )}
                                    />
                                </Field>
                            </div>

                            <Field
                                id="selection-description"
                                label="Keterangan"
                                optional
                                error={errors.description}
                                hint="Mis. alamat lengkap dan apa saja yang perlu dibawa."
                            >
                                <Textarea
                                    id="selection-description"
                                    name="description"
                                    maxLength={500}
                                    defaultValue={schedule?.description ?? ''}
                                    {...describedBy(
                                        'selection-description',
                                        errors.description,
                                        true,
                                    )}
                                />
                            </Field>

                            {editing && schedule.applications_count > 0 && (
                                <p className="flex gap-1.5 text-xs text-muted-foreground">
                                    <TriangleAlert
                                        className="mt-px size-3.5 shrink-0"
                                        aria-hidden
                                    />
                                    {schedule.applications_count} pendaftar
                                    memakai jadwal ini. Perubahan langsung
                                    terlihat oleh mereka, tanpa pemberitahuan
                                    otomatis.
                                </p>
                            )}

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing ? 'Simpan' : 'Tambah jadwal'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
