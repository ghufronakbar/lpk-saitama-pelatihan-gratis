import { Form } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store, update } from '@/routes/dashboard/referrals';
import type { ReferralRow } from '@/types';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Kosong = tambah referral baru. */
    referral: ReferralRow | null;
};

/** Tambah / ubah referral: nama, kode, aktif (K-34). */
export default function ReferralDialog({
    open,
    onOpenChange,
    referral,
}: Props) {
    const editing = referral !== null;
    const action = editing ? update.form(referral.id) : store.form();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {editing ? 'Ubah referral' : 'Tambah referral'}
                    </DialogTitle>
                    <DialogDescription>
                        Peserta yang mendaftar dengan kode ini tercatat otomatis
                        dari referral ini.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    // Remount saat berganti referral supaya nilai awal ikut berganti.
                    key={referral?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    disableWhileProcessing
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="referral-name">Nama</Label>
                                <Input
                                    id="referral-name"
                                    name="name"
                                    required
                                    autoFocus
                                    maxLength={100}
                                    autoComplete="off"
                                    defaultValue={referral?.name}
                                    placeholder="Mis. Budi Santoso, SMKN 1 Magelang, Instagram"
                                    aria-describedby="referral-name-hint"
                                    aria-invalid={
                                        errors.name ? true : undefined
                                    }
                                />
                                <p
                                    id="referral-name-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    Nama ini juga terlihat oleh peserta yang
                                    memakai kodenya.
                                </p>
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="referral-code">Kode</Label>
                                <Input
                                    id="referral-code"
                                    name="code"
                                    required
                                    maxLength={20}
                                    autoComplete="off"
                                    autoCapitalize="characters"
                                    spellCheck={false}
                                    defaultValue={referral?.code}
                                    placeholder="BUDI01"
                                    className="font-mono tracking-wider uppercase"
                                    aria-describedby="referral-code-hint"
                                    aria-invalid={
                                        errors.code ? true : undefined
                                    }
                                    onBlur={(event) => {
                                        event.currentTarget.value =
                                            event.currentTarget.value
                                                .replace(/\s+/g, '')
                                                .toUpperCase();
                                    }}
                                />
                                <p
                                    id="referral-code-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    Huruf dan angka saja, 3–20 karakter. Peserta
                                    boleh mengetik dengan huruf kecil.
                                </p>
                                <InputError message={errors.code} />
                                {editing && referral.users_count > 0 && (
                                    <p className="flex gap-1.5 text-xs text-muted-foreground">
                                        <TriangleAlert
                                            className="mt-px size-3.5 shrink-0"
                                            aria-hidden
                                        />
                                        Jika kode diubah, kode dan tautan lama
                                        tidak bisa dipakai lagi.{' '}
                                        {referral.users_count} akun yang sudah
                                        tercatat tetap terhubung.
                                    </p>
                                )}
                            </div>

                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="referral-active"
                                    name="is_active"
                                    defaultChecked={referral?.is_active ?? true}
                                    className="mt-0.5"
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="referral-active">
                                        Aktif
                                    </Label>
                                    <p className="text-xs text-muted-foreground">
                                        Kode nonaktif ditolak saat mendaftar.
                                        Akun yang sudah tercatat tidak berubah.
                                    </p>
                                </div>
                            </div>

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
                                    {editing ? 'Simpan' : 'Tambah referral'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
