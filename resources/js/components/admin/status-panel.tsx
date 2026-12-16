import { Link, router } from '@inertiajs/react';
import { Info, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import StatusBadge, { STATUS_META } from '@/components/admin/status-badge';
import ScheduleSelect from '@/components/admin/schedule-select';
import { controlClassName } from '@/components/form/fields';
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
import { cn } from '@/lib/utils';
import { status as statusRoute } from '@/routes/dashboard/applications';
import { index as selectionsIndex } from '@/routes/dashboard/selections';
import type {
    AdminApplication,
    ApplicationStatus,
    Option,
    SelectionSchedule,
} from '@/types';

const NOTE_MAX = 255;

/** Status akhir yang perlu konfirmasi karena terlihat langsung oleh peserta. */
const NEEDS_CONFIRMATION: ApplicationStatus[] = ['accepted', 'rejected'];

type Props = {
    application: AdminApplication;
    transitions: Option[];
    whatsappUrl: string | null;
    /** Jadwal yang bisa dipilih untuk status Seleksi (K-45). */
    schedules: SelectionSchedule[];
    currentSchedule: SelectionSchedule | null;
};

/** Ubah status + catatan internal (K-08). Pilihan hanya transisi yang valid. */
export default function StatusPanel({
    application,
    transitions,
    whatsappUrl,
    schedules,
    currentSchedule,
}: Props) {
    const [target, setTarget] = useState('');
    // null = belum dipilih di sini, ikuti jadwal pendaftar saat ini (jika ada).
    const [pickedSchedule, setPickedSchedule] = useState<string | null>(null);
    const scheduleId =
        pickedSchedule ?? (currentSchedule ? String(currentSchedule.id) : '');
    const [note, setNote] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const [confirming, setConfirming] = useState(false);
    // Isi dialog konfirmasi disimpan terpisah supaya tidak kosong saat animasi tutup
    // (pilihan di form sudah direset begitu status tersimpan).
    const [confirmation, setConfirmation] = useState({
        status: '',
        label: '',
        note: '',
    });

    const labelOf = (value: string) =>
        transitions.find((option) => option.value === value)?.label ?? '';

    const save = () => {
        router.patch(
            statusRoute.url(application.id),
            {
                status: target,
                note,
                ...(target === 'selection' && {
                    selection_schedule_id: Number(scheduleId),
                }),
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setConfirming(false);
                },
                onSuccess: () => {
                    setTarget('');
                    setPickedSchedule(null);
                    setNote('');
                    setErrors({});
                },
                onError: (next) => setErrors(next),
            },
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (!target) {
            setErrors({ status: 'Pilih status tujuan.' });

            return;
        }

        if (target === 'selection' && !scheduleId) {
            setErrors({ selection_schedule_id: 'Pilih jadwal seleksi.' });

            return;
        }

        if (NEEDS_CONFIRMATION.includes(target as ApplicationStatus)) {
            setConfirmation({
                status: target,
                label: labelOf(target),
                note: note.trim(),
            });
            setConfirming(true);

            return;
        }

        save();
    };

    if (transitions.length === 0) {
        return (
            <section className="grid gap-3 rounded-lg border p-4">
                <h2 className="font-semibold">Ubah status</h2>
                <p className="flex gap-2 text-sm text-muted-foreground">
                    <Info className="mt-0.5 size-4 shrink-0" aria-hidden />
                    <span>
                        Peserta belum mengirim pendaftaran (berhenti di langkah{' '}
                        {application.current_step} dari 4). Status bisa diubah
                        setelah peserta menekan &ldquo;Kirim&rdquo;.
                    </span>
                </p>
                {whatsappUrl && (
                    <Button variant="outline" asChild>
                        <a
                            href={whatsappUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <MessageCircle />
                            Ingatkan lewat WhatsApp
                        </a>
                    </Button>
                )}
            </section>
        );
    }

    return (
        <section className="rounded-lg border p-4">
            <h2 className="mb-3 font-semibold">Ubah status</h2>

            <form onSubmit={submit} className="grid gap-4" noValidate>
                <fieldset className="grid gap-2">
                    <legend className="mb-2 text-sm text-muted-foreground">
                        Dari{' '}
                        <StatusBadge
                            status={application.status}
                            label={application.status_label}
                            className="align-middle"
                        />{' '}
                        menjadi:
                    </legend>
                    {transitions.map((option) => {
                        const meta =
                            STATUS_META[option.value as ApplicationStatus];
                        const Icon = meta.icon;
                        const checked = target === option.value;

                        return (
                            <label
                                key={option.value}
                                className={cn(
                                    'flex cursor-pointer items-center gap-3 rounded-md border px-3 py-2.5 text-sm transition-colors has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50',
                                    checked
                                        ? 'border-primary bg-primary/5'
                                        : 'hover:bg-muted',
                                )}
                            >
                                <input
                                    type="radio"
                                    name="status"
                                    value={option.value}
                                    checked={checked}
                                    onChange={() => {
                                        setTarget(option.value);
                                        setErrors({});
                                    }}
                                    className="sr-only"
                                />
                                <span
                                    className={cn(
                                        'flex size-7 items-center justify-center rounded-full',
                                        meta.tone,
                                    )}
                                >
                                    <Icon className="size-4" aria-hidden />
                                </span>
                                <span className="flex-1 font-medium">
                                    {option.label}
                                </span>
                                <span
                                    aria-hidden
                                    className={cn(
                                        'size-4 rounded-full border',
                                        checked &&
                                            'border-[5px] border-primary',
                                    )}
                                />
                            </label>
                        );
                    })}
                    {errors.status && (
                        <p className="text-sm text-destructive" role="alert">
                            {errors.status}
                        </p>
                    )}
                </fieldset>

                {target === 'selection' &&
                    (schedules.length === 0 ? (
                        <p className="flex gap-2 rounded-md bg-muted px-3 py-2.5 text-sm">
                            <Info
                                className="mt-0.5 size-4 shrink-0"
                                aria-hidden
                            />
                            <span>
                                Belum ada jadwal seleksi yang akan datang.{' '}
                                <Link
                                    href={selectionsIndex()}
                                    className="font-medium underline underline-offset-2"
                                >
                                    Tambah jadwal di menu Seleksi
                                </Link>
                            </span>
                        </p>
                    ) : (
                        <ScheduleSelect
                            id="status-schedule"
                            schedules={schedules}
                            value={scheduleId}
                            error={errors.selection_schedule_id}
                            onChange={(value) => {
                                setPickedSchedule(value);
                                setErrors({});
                            }}
                        />
                    ))}

                <div className="grid gap-1.5">
                    <label
                        htmlFor="status-note"
                        className="text-sm font-medium"
                    >
                        Catatan internal{' '}
                        <span className="font-normal text-muted-foreground">
                            (opsional, tidak terlihat peserta)
                        </span>
                    </label>
                    <textarea
                        id="status-note"
                        value={note}
                        maxLength={NOTE_MAX}
                        rows={3}
                        onChange={(event) => setNote(event.target.value)}
                        placeholder="Mis. sudah wawancara 16 Des, berkas lengkap"
                        aria-invalid={errors.note ? true : undefined}
                        className={cn(controlClassName, 'min-h-20 py-2')}
                    />
                    <div className="flex justify-between gap-2 text-xs">
                        <span className="text-destructive">{errors.note}</span>
                        <span className="text-muted-foreground tabular-nums">
                            {note.length}/{NOTE_MAX}
                        </span>
                    </div>
                </div>

                <Button
                    type="submit"
                    disabled={
                        processing ||
                        !target ||
                        (target === 'selection' && schedules.length === 0)
                    }
                >
                    {processing && <Spinner />}
                    Simpan status
                </Button>
            </form>

            <Dialog open={confirming} onOpenChange={setConfirming}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Ubah status menjadi {confirmation.label}?
                        </DialogTitle>
                        <DialogDescription>
                            Status ini langsung terlihat oleh peserta di halaman
                            pendaftarannya. Jika keliru, status masih bisa
                            dikembalikan ke &ldquo;Sedang Diproses&rdquo;.
                        </DialogDescription>
                    </DialogHeader>
                    {confirmation.note && (
                        <p className="rounded-md bg-muted px-3 py-2 text-sm">
                            <span className="text-muted-foreground">
                                Catatan:{' '}
                            </span>
                            {confirmation.note}
                        </p>
                    )}
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline" disabled={processing}>
                                Batal
                            </Button>
                        </DialogClose>
                        <Button
                            onClick={save}
                            disabled={processing}
                            variant={
                                confirmation.status === 'rejected'
                                    ? 'destructive'
                                    : 'default'
                            }
                        >
                            {processing && <Spinner />}
                            Ya, ubah ke {confirmation.label}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </section>
    );
}
