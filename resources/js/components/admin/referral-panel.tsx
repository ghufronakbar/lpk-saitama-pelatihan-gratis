import { router } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import { NativeSelect } from '@/components/form/fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { referral as referralRoute } from '@/routes/dashboard/applications';
import type { ReferralSummary } from '@/types';

type Props = {
    applicationId: string;
    current: ReferralSummary | null;
    /** Semua referral, termasuk yang nonaktif. */
    referrals: ReferralSummary[];
};

/** Referral pendaftar + ubah oleh admin (K-37), mis. peserta salah mengisi kode. */
export default function ReferralPanel({
    applicationId,
    current,
    referrals,
}: Props) {
    const [editing, setEditing] = useState(false);
    const [value, setValue] = useState('');
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);

    const startEditing = () => {
        setValue(current ? String(current.id) : '');
        setError(undefined);
        setEditing(true);
    };

    const save = (event: React.FormEvent) => {
        event.preventDefault();

        router.patch(
            referralRoute.url(applicationId),
            { referral_id: Number(value) },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setEditing(false),
                onError: (errors) => setError(errors.referral_id),
            },
        );
    };

    const unchanged = value === (current ? String(current.id) : '');

    return (
        <section className="grid gap-3 rounded-lg border p-4">
            <div className="flex items-center justify-between gap-2">
                <h2 className="font-semibold">Referral</h2>
                {!editing && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="-my-1"
                        onClick={startEditing}
                    >
                        <Pencil />
                        Ubah
                    </Button>
                )}
            </div>

            {editing ? (
                <form onSubmit={save} className="grid gap-3" noValidate>
                    <label className="grid gap-1.5 text-sm">
                        <span className="sr-only">Pilih referral</span>
                        <NativeSelect
                            value={value}
                            onChange={(event) => setValue(event.target.value)}
                            aria-invalid={error ? true : undefined}
                            className="h-10"
                        >
                            {!current && (
                                <option value="" disabled>
                                    Pilih referral
                                </option>
                            )}
                            {referrals.map((referral) => (
                                <option key={referral.id} value={referral.id}>
                                    {referral.name} ({referral.code})
                                    {referral.is_active ? '' : ' · nonaktif'}
                                </option>
                            ))}
                        </NativeSelect>
                    </label>
                    {error && (
                        <p className="text-sm text-destructive" role="alert">
                            {error}
                        </p>
                    )}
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
                            disabled={processing || unchanged}
                        >
                            {processing && <Spinner />}
                            Simpan
                        </Button>
                    </div>
                </form>
            ) : current ? (
                <p className="grid gap-0.5 text-sm">
                    <span className="font-medium">{current.name}</span>
                    <span className="font-mono text-xs tracking-wider text-muted-foreground">
                        {current.code}
                        {!current.is_active && (
                            <span className="font-sans tracking-normal">
                                {' '}
                                · nonaktif
                            </span>
                        )}
                    </span>
                </p>
            ) : (
                <p className="text-sm text-muted-foreground">Tanpa referral.</p>
            )}

            <p className="text-xs text-muted-foreground">
                Diisi peserta saat membuat akun. Peserta tidak bisa mengubahnya
                sendiri.
            </p>
        </section>
    );
}
