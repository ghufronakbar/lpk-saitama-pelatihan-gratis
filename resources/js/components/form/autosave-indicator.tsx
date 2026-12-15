import { Check, CloudOff, LoaderCircle, RefreshCw } from 'lucide-react';
import type { AutosaveStatus } from '@/hooks/use-autosave';
import { formatTime } from '@/lib/date';

type Props = {
    status: AutosaveStatus;
    savedAt: Date | null;
};

/** Status simpan otomatis. role="status" supaya dibacakan pembaca layar. */
export default function AutosaveIndicator({ status, savedAt }: Props) {
    return (
        <p
            role="status"
            className="flex min-h-5 items-center gap-1.5 text-xs text-muted-foreground"
        >
            {status === 'saving' || status === 'pending' ? (
                <>
                    <LoaderCircle className="size-3.5 animate-spin" />
                    Menyimpan…
                </>
            ) : status === 'saved' && savedAt ? (
                <>
                    <Check className="size-3.5 text-green-700 dark:text-green-400" />
                    Tersimpan otomatis · {formatTime(savedAt)}
                </>
            ) : status === 'retrying' ? (
                <span className="flex items-center gap-1.5 text-amber-700 dark:text-amber-400">
                    <RefreshCw className="size-3.5" />
                    Belum tersimpan, mencoba lagi…
                </span>
            ) : status === 'offline' ? (
                <span className="flex items-center gap-1.5 text-amber-700 dark:text-amber-400">
                    <CloudOff className="size-3.5" />
                    Tidak ada internet. Isian disimpan di HP ini dulu.
                </span>
            ) : status === 'expired' ? (
                <span className="text-amber-700 dark:text-amber-400">
                    Sesi berakhir.{' '}
                    <a href="/login" className="font-semibold underline">
                        Masuk lagi
                    </a>{' '}
                    untuk menyimpan isian.
                </span>
            ) : (
                'Isian tersimpan otomatis.'
            )}
        </p>
    );
}
