import { router } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import ScheduleSelect from '@/components/admin/schedule-select';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { selection as selectionRoute } from '@/routes/dashboard/applications';
import type { SelectionSchedule } from '@/types';

type Props = {
    applicationId: string;
    current: SelectionSchedule;
    schedules: SelectionSchedule[];
    /** Jadwal hanya bisa diganti selama statusnya Seleksi. */
    canChange: boolean;
};

/** Jadwal seleksi pendaftar + ganti jadwal tanpa mengubah status (K-45). */
export default function SelectionPanel({
    applicationId,
    current,
    schedules,
    canChange,
}: Props) {
    const [editing, setEditing] = useState(false);
    const [value, setValue] = useState(String(current.id));
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);

    const startEditing = () => {
        setValue(String(current.id));
        setError(undefined);
        setEditing(true);
    };

    const save = (event: React.FormEvent) => {
        event.preventDefault();

        router.patch(
            selectionRoute.url(applicationId),
            { selection_schedule_id: Number(value) },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setEditing(false),
                onError: (errors) => setError(errors.selection_schedule_id),
            },
        );
    };

    return (
        <section className="grid gap-3 rounded-lg border p-4">
            <div className="flex items-center justify-between gap-2">
                <h2 className="font-semibold">Jadwal seleksi</h2>
                {canChange && !editing && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="-my-1"
                        onClick={startEditing}
                    >
                        <Pencil />
                        Ganti
                    </Button>
                )}
            </div>

            {editing && canChange ? (
                <form onSubmit={save} className="grid gap-3" noValidate>
                    <ScheduleSelect
                        id="change-schedule"
                        schedules={schedules}
                        value={value}
                        error={error}
                        onChange={(next) => {
                            setValue(next);
                            setError(undefined);
                        }}
                    />
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={processing}
                            onClick={() => setEditing(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                processing || value === String(current.id)
                            }
                        >
                            {processing && <Spinner />}
                            Simpan
                        </Button>
                    </div>
                </form>
            ) : (
                <div className="grid gap-1 text-sm">
                    <p className="font-medium">{current.label}</p>
                    {current.description && (
                        <p className="break-words whitespace-pre-line text-muted-foreground">
                            {current.description}
                        </p>
                    )}
                </div>
            )}

            {canChange && (
                <p className="text-xs text-muted-foreground">
                    Tempat, jadwal, dan keterangan ini terlihat oleh peserta.
                </p>
            )}
        </section>
    );
}
