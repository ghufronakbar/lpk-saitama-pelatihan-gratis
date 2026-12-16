import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import StatusBadge from '@/components/admin/status-badge';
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
import { destroy } from '@/routes/dashboard/applications';
import type { AdminApplication } from '@/types';

/** Harus diketik admin sebelum tombol hapus aktif. */
const CONFIRM_WORD = 'HAPUS';

type Props = {
    application: AdminApplication;
    name: string;
    /** Jumlah berkas yang sudah diupload. */
    documentCount: number;
};

/** Hapus permanen peserta beserta akun dan berkasnya (K-49). */
export default function DeleteApplicantPanel({
    application,
    name,
    documentCount,
}: Props) {
    const [open, setOpen] = useState(false);
    const [typed, setTyped] = useState('');
    const [processing, setProcessing] = useState(false);

    const confirmed = typed.trim().toUpperCase() === CONFIRM_WORD;

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (!confirmed || processing) {
            return;
        }

        router.delete(destroy.url(application.id), {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <section className="grid gap-3 rounded-lg border border-destructive/40 p-4">
            <h2 className="font-semibold">Hapus peserta</h2>
            <p className="text-sm text-muted-foreground">
                Untuk data percobaan atau pendaftar yang meminta datanya
                dihapus. Tidak bisa dibatalkan.
            </p>
            <Button
                variant="outline"
                className="text-destructive hover:text-destructive dark:text-red-400 dark:hover:text-red-400"
                onClick={() => {
                    setTyped('');
                    setOpen(true);
                }}
            >
                <Trash2 />
                Hapus peserta ini
            </Button>

            <Dialog
                open={open}
                onOpenChange={(next) => !processing && setOpen(next)}
            >
                <DialogContent>
                    <form onSubmit={submit} className="grid gap-4" noValidate>
                        <DialogHeader>
                            <DialogTitle className="break-words">
                                Hapus {name}?
                            </DialogTitle>
                            <DialogDescription>
                                Data dihapus permanen dan tidak bisa
                                dikembalikan.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid gap-2 rounded-md bg-muted px-3 py-2.5 text-sm">
                            <p className="flex flex-wrap items-center gap-2">
                                <span className="font-mono">
                                    {application.reference}
                                </span>
                                <StatusBadge
                                    status={application.status}
                                    label={application.status_label}
                                />
                            </p>
                            <ul className="list-disc pl-4">
                                <li>
                                    Akun peserta, jadi tidak bisa login lagi
                                </li>
                                <li>Isian formulir dan riwayat status</li>
                                {documentCount > 0 && (
                                    <li>
                                        {documentCount} berkas yang sudah
                                        diupload
                                    </li>
                                )}
                            </ul>
                            <p className="text-muted-foreground">
                                Email dan nomor WhatsApp-nya bisa dipakai
                                mendaftar lagi.
                            </p>
                        </div>

                        <label className="grid gap-1.5 text-sm">
                            <span>
                                Ketik{' '}
                                <strong className="font-semibold">
                                    {CONFIRM_WORD}
                                </strong>{' '}
                                untuk melanjutkan
                            </span>
                            <Input
                                value={typed}
                                onChange={(event) =>
                                    setTyped(event.target.value)
                                }
                                autoComplete="off"
                                autoCapitalize="characters"
                                spellCheck={false}
                            />
                        </label>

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
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={!confirmed || processing}
                            >
                                {processing && <Spinner />}
                                Hapus permanen
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
