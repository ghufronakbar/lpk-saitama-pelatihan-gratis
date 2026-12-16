import { Head, Link, router } from '@inertiajs/react';
import {
    CircleCheck,
    CircleSlash,
    Copy,
    Handshake,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import ReferralDialog from '@/components/admin/referral-dialog';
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
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';
import { index as applicationsIndex } from '@/routes/dashboard/applications';
import { destroy, index as referralsIndex } from '@/routes/dashboard/referrals';
import type { ReferralRow } from '@/types';

type Props = {
    referrals: ReferralRow[];
};

const number = new Intl.NumberFormat('id-ID');

/** Kelola referral: nama + kode, dan berapa pendaftar dari tiap referral. */
export default function ReferralsIndex({ referrals }: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<ReferralRow | null>(null);
    // Barisnya tetap disimpan saat dialog ditutup supaya isinya tidak berubah di tengah animasi.
    const [deleting, setDeleting] = useState<ReferralRow | null>(null);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [processing, setProcessing] = useState(false);
    const [, copy] = useClipboard();

    const openForm = (referral: ReferralRow | null) => {
        setEditing(referral);
        setDialogOpen(true);
    };

    const openDelete = (referral: ReferralRow) => {
        setDeleting(referral);
        setDeleteOpen(true);
    };

    const copyLink = async (referral: ReferralRow) => {
        if (await copy(referral.link)) {
            toast.success(`Tautan ${referral.code} disalin.`, {
                description: referral.link,
            });
        } else {
            toast.error('Tautan gagal disalin. Salin manual:', {
                description: referral.link,
            });
        }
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
                setDeleteOpen(false);
            },
        });
    };

    return (
        <>
            <Head title="Referral" />

            <div className="grid gap-5 p-4 md:p-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div className="grid gap-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Referral
                        </h1>
                        <p className="max-w-prose text-sm text-muted-foreground">
                            Bagikan kode atau tautan ke perekrut, sekolah, atau
                            kampanye. Peserta yang mendaftar dengan kode itu
                            tercatat otomatis.
                        </p>
                    </div>
                    <Button onClick={() => openForm(null)}>
                        <Plus />
                        Tambah referral
                    </Button>
                </header>

                <div className="overflow-hidden rounded-xl border bg-card">
                    {referrals.length === 0 ? (
                        <EmptyState onAdd={() => openForm(null)} />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50 text-xs text-muted-foreground">
                                    <tr>
                                        <Th>Referral</Th>
                                        <Th className="hidden sm:table-cell">
                                            Status
                                        </Th>
                                        <Th className="text-right">Akun</Th>
                                        <Th className="hidden text-right md:table-cell">
                                            Kirim formulir
                                        </Th>
                                        <Th className="hidden text-right md:table-cell">
                                            Diterima
                                        </Th>
                                        <Th>
                                            <span className="sr-only">
                                                Aksi
                                            </span>
                                        </Th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {referrals.map((referral) => (
                                        <Row
                                            key={referral.id}
                                            referral={referral}
                                            onCopy={() => copyLink(referral)}
                                            onEdit={() => openForm(referral)}
                                            onDelete={() =>
                                                openDelete(referral)
                                            }
                                        />
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                <p className="text-xs text-muted-foreground">
                    &ldquo;Akun&rdquo; = sudah membuat akun. &ldquo;Kirim
                    formulir&rdquo; = sudah menekan Kirim (status apa pun selain
                    Belum Dikirim). Referral hanya bisa dihapus jika tidak ada
                    akun yang memakainya.
                </p>
            </div>

            <ReferralDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                referral={editing}
            />

            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                {deleting && deleting.users_count > 0 ? (
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>
                                {deleting.code} belum bisa dihapus
                            </DialogTitle>
                            <DialogDescription>
                                Masih dipakai{' '}
                                {number.format(deleting.users_count)} akun
                                peserta. Hapus dulu pesertanya dari halaman
                                detail, atau pindahkan ke referral lain. Jika
                                datanya asli, nonaktifkan saja referral ini.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button variant="outline">Tutup</Button>
                            </DialogClose>
                            <Button asChild>
                                <Link href={accountsUrl(deleting)}>
                                    Lihat pesertanya
                                </Link>
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                ) : (
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>
                                Hapus referral {deleting?.code}?
                            </DialogTitle>
                            <DialogDescription>
                                Tidak ada akun yang memakai kode ini. Setelah
                                dihapus, kode dan tautannya tidak bisa dipakai
                                lagi.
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
                )}
            </Dialog>
        </>
    );
}

/** Semua pendaftar dengan referral ini, termasuk yang belum mengirim formulir. */
function accountsUrl(referral: ReferralRow): string {
    return applicationsIndex.url({
        query: { status: 'semua', referral: String(referral.id) },
    });
}

function Row({
    referral,
    onCopy,
    onEdit,
    onDelete,
}: {
    referral: ReferralRow;
    onCopy: () => void;
    onEdit: () => void;
    onDelete: () => void;
}) {
    return (
        <tr
            className={cn(
                'hover:bg-muted/40',
                !referral.is_active && 'text-muted-foreground',
            )}
        >
            <td className="w-full max-w-0 px-3 py-3 sm:w-auto sm:max-w-64">
                <span className="block truncate font-medium text-foreground">
                    {referral.name}
                </span>
                <span className="font-mono text-xs tracking-wider">
                    {referral.code}
                </span>
                <ActiveBadge
                    active={referral.is_active}
                    className="mt-1 ml-2 sm:hidden"
                />
                <span className="block text-xs text-muted-foreground md:hidden">
                    {number.format(referral.submitted_count)} kirim formulir ·{' '}
                    {number.format(referral.accepted_count)} diterima
                </span>
            </td>
            <td className="hidden px-3 py-3 sm:table-cell">
                <ActiveBadge active={referral.is_active} />
            </td>
            <Count value={referral.users_count} href={accountsUrl(referral)} />
            <Count
                value={referral.submitted_count}
                className="hidden md:table-cell"
                href={applicationsIndex.url({
                    query: { referral: String(referral.id) },
                })}
            />
            <Count
                value={referral.accepted_count}
                className="hidden md:table-cell"
            />
            <td className="py-2 pr-2 pl-0">
                <div className="flex justify-end sm:gap-1">
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={onCopy}
                        className="px-2 xl:px-3"
                        aria-label={`Salin tautan ${referral.code}`}
                        title={referral.link}
                    >
                        <Copy />
                        <span className="hidden xl:inline">Salin tautan</span>
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={onEdit}
                        className="px-2 xl:px-3"
                        aria-label={`Ubah ${referral.code}`}
                        title="Ubah"
                    >
                        <Pencil />
                        <span className="hidden xl:inline">Ubah</span>
                    </Button>
                    {/* Masih dipakai: dialognya menjelaskan cara menghapus pesertanya dulu. */}
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={onDelete}
                        className={cn(
                            'px-2',
                            referral.users_count === 0
                                ? 'text-destructive hover:text-destructive dark:text-red-400 dark:hover:text-red-400'
                                : 'text-muted-foreground',
                        )}
                        aria-label={`Hapus ${referral.code}`}
                        title="Hapus"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </td>
        </tr>
    );
}

function ActiveBadge({
    active,
    className,
}: {
    active: boolean;
    className?: string;
}) {
    const Icon = active ? CircleCheck : CircleSlash;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                active
                    ? 'bg-green-100 text-green-900 dark:bg-green-950 dark:text-green-300'
                    : 'bg-muted text-muted-foreground',
                className,
            )}
        >
            <Icon className="size-3.5 shrink-0" aria-hidden />
            {active ? 'Aktif' : 'Nonaktif'}
        </span>
    );
}

function Count({
    value,
    href,
    className,
}: {
    value: number;
    href?: string;
    className?: string;
}) {
    return (
        <td className={cn('px-3 py-3 text-right tabular-nums', className)}>
            {href && value > 0 ? (
                <Link
                    href={href}
                    className="font-medium text-foreground hover:underline"
                >
                    {number.format(value)}
                </Link>
            ) : (
                number.format(value)
            )}
        </td>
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
            <Handshake className="size-8 text-muted-foreground" aria-hidden />
            <p className="font-medium">Belum ada referral</p>
            <p className="max-w-sm text-sm text-muted-foreground">
                Kode referral wajib diisi saat mendaftar. Selama belum ada
                referral aktif, calon peserta tidak bisa membuat akun.
            </p>
            <Button variant="outline" size="sm" onClick={onAdd}>
                <Plus />
                Tambah referral
            </Button>
        </div>
    );
}

ReferralsIndex.layout = {
    breadcrumbs: [{ title: 'Referral', href: referralsIndex() }],
};
