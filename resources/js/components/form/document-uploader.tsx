import {
    Camera,
    CircleAlert,
    CircleCheck,
    CircleDashed,
    ExternalLink,
    FileText,
    LoaderCircle,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    ACCEPT,
    compressImage,
    deleteDocument,
    formatSize,
    isAccepted,
    isPdf,
    MAX_UPLOAD_BYTES,
    UploadError,
    uploadDocument,
} from '@/lib/documents';
import { cn } from '@/lib/utils';
import {
    destroy as destroyRoute,
    store as storeRoute,
} from '@/routes/form/documents';
import type { DocumentSlot } from '@/types';

type Phase = 'idle' | 'preparing' | 'uploading' | 'deleting' | 'error';

type Props = {
    slot: DocumentSlot;
    onChange: (slot: DocumentSlot) => void;
    /** Pendaftaran sudah dikirim dari perangkat lain. */
    onLocked: () => void;
    /** Isian tambahan di dalam kartu, mis. nomor kartu BPJS (K-31). */
    children?: ReactNode;
};

/**
 * Satu kartu berkas: pilih/foto → kompres → upload langsung (dengan progress).
 * Berkas tersimpan begitu dipilih, jadi refresh tidak menghilangkannya.
 */
export default function DocumentUploader({
    slot,
    onChange,
    onLocked,
    children,
}: Props) {
    const inputId = useId();
    const [phase, setPhase] = useState<Phase>('idle');
    const [progress, setProgress] = useState(0);
    const [error, setError] = useState<string | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    // File terakhir yang gagal karena jaringan/server, untuk tombol "Coba lagi".
    const [retryFile, setRetryFile] = useState<File | null>(null);
    const controller = useRef<AbortController | null>(null);

    useEffect(() => () => controller.current?.abort(), []);

    const fail = (reason: unknown) => {
        if (reason instanceof DOMException && reason.name === 'AbortError') {
            setPhase('idle');

            return;
        }

        if (reason instanceof UploadError && reason.locked) {
            onLocked();

            return;
        }

        // Ditolak karena isi file (422) atau sesi habis: mencoba file yang sama tidak membantu.
        if (!(reason instanceof UploadError) || !reason.retryable) {
            setRetryFile(null);
        }

        setError(
            reason instanceof Error
                ? reason.message
                : 'Upload gagal. Coba lagi.',
        );
        setPhase('error');
    };

    const upload = async (file: File) => {
        setRetryFile(null);
        setError(null);
        setConfirmDelete(false);

        if (!isAccepted(file)) {
            setError('Format harus JPG, PNG, atau PDF.');
            setPhase('error');

            return;
        }

        setPhase('preparing');
        const prepared = await compressImage(file);

        if (prepared.size > MAX_UPLOAD_BYTES) {
            setError(
                `Ukuran file ${formatSize(prepared.size)}, maksimal 5 MB.` +
                    (isPdf(prepared)
                        ? ' Coba scan ulang dengan resolusi lebih kecil, atau foto berkasnya.'
                        : ''),
            );
            setPhase('error');

            return;
        }

        controller.current = new AbortController();
        setRetryFile(prepared);
        setProgress(0);
        setPhase('uploading');

        try {
            const next = await uploadDocument(
                storeRoute.url({ type: slot.type }),
                prepared,
                setProgress,
                controller.current.signal,
            );
            setRetryFile(null);
            setPhase('idle');
            onChange(next);
        } catch (reason) {
            fail(reason);
        }
    };

    const remove = async () => {
        setConfirmDelete(false);
        setError(null);
        setPhase('deleting');

        try {
            const next = await deleteDocument(
                destroyRoute.url({ type: slot.type }),
            );
            setPhase('idle');
            onChange(next);
        } catch (reason) {
            fail(reason);
        }
    };

    const busy =
        phase === 'preparing' || phase === 'uploading' || phase === 'deleting';
    const file = slot.file;
    const errorId = `${inputId}-error`;

    const picker = (
        <input
            id={inputId}
            type="file"
            accept={ACCEPT}
            className="sr-only"
            disabled={busy}
            aria-describedby={error ? errorId : undefined}
            onChange={(event) => {
                const selected = event.target.files?.[0];
                // Kosongkan supaya memilih file yang sama lagi tetap terdeteksi.
                event.target.value = '';

                if (selected) {
                    void upload(selected);
                }
            }}
        />
    );

    return (
        <li
            className={cn(
                'grid gap-3 rounded-lg border p-4',
                phase === 'error' && 'border-destructive/60',
            )}
            data-document={slot.type}
        >
            <div className="flex items-start gap-3">
                {file ? (
                    <CircleCheck className="mt-0.5 size-5 shrink-0 text-green-700 dark:text-green-400" />
                ) : (
                    <CircleDashed className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                )}
                <div className="grid min-w-0 gap-0.5">
                    <p className="font-medium">{slot.label}</p>
                    <p className="text-xs text-muted-foreground">{slot.hint}</p>
                </div>
            </div>

            {file && phase !== 'uploading' && phase !== 'preparing' ? (
                <div className="flex items-center gap-3 rounded-md bg-muted/60 p-2">
                    <a
                        href={file.url}
                        target="_blank"
                        rel="noopener"
                        className="shrink-0 overflow-hidden rounded border bg-background"
                        aria-label={`Lihat ${slot.label}`}
                    >
                        {isPdf(file.mime) ? (
                            <span className="flex size-14 items-center justify-center text-red-700 dark:text-red-400">
                                <FileText className="size-7" />
                            </span>
                        ) : (
                            <img
                                src={file.url}
                                alt=""
                                className="size-14 object-cover"
                                loading="lazy"
                            />
                        )}
                    </a>
                    <div className="grid min-w-0 flex-1 gap-0.5 text-sm">
                        <p className="truncate font-medium">{file.name}</p>
                        <p className="text-xs text-muted-foreground">
                            {isPdf(file.mime) ? 'PDF' : 'Foto'} ·{' '}
                            {formatSize(file.size)}
                        </p>
                        <a
                            href={file.url}
                            target="_blank"
                            rel="noopener"
                            className="inline-flex items-center gap-1 text-xs font-medium text-navy-700 underline-offset-2 hover:underline dark:text-sun-400"
                        >
                            Lihat
                            <ExternalLink className="size-3" />
                        </a>
                    </div>
                </div>
            ) : null}

            {phase === 'preparing' || phase === 'uploading' ? (
                <div className="grid gap-2" role="status">
                    <div className="flex items-center justify-between gap-2 text-sm">
                        <span className="flex items-center gap-2">
                            <LoaderCircle className="size-4 animate-spin" />
                            {phase === 'preparing'
                                ? 'Menyiapkan foto…'
                                : `Mengunggah… ${progress}%`}
                        </span>
                        {phase === 'uploading' && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => controller.current?.abort()}
                            >
                                Batal
                            </Button>
                        )}
                    </div>
                    <div
                        className="h-2 overflow-hidden rounded-full bg-muted"
                        role="progressbar"
                        aria-label={`Upload ${slot.label}`}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-valuenow={phase === 'uploading' ? progress : 0}
                    >
                        <div
                            className="h-full rounded-full bg-navy-700 transition-[width] dark:bg-sun-400"
                            style={{
                                width: `${phase === 'uploading' ? progress : 0}%`,
                            }}
                        />
                    </div>
                </div>
            ) : !file ? (
                <label
                    htmlFor={inputId}
                    className={cn(
                        'flex min-h-24 cursor-pointer flex-col items-center justify-center gap-1 rounded-md border-2 border-dashed px-4 py-4 text-center transition-colors hover:border-navy-700 hover:bg-accent has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50 dark:hover:border-sun-400',
                        phase === 'error' && 'border-destructive/60',
                    )}
                >
                    {picker}
                    <Camera className="size-6 text-navy-700 dark:text-sun-400" />
                    <span className="text-sm font-semibold">
                        Ambil foto / pilih file
                    </span>
                    <span className="text-xs text-muted-foreground">
                        JPG, PNG, atau PDF · maks. 5 MB
                    </span>
                </label>
            ) : (
                <div className="flex flex-wrap items-center gap-2">
                    {confirmDelete ? (
                        <>
                            <span className="text-sm">Hapus berkas ini?</span>
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                className="h-9"
                                onClick={() => void remove()}
                            >
                                Ya, hapus
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="h-9"
                                onClick={() => setConfirmDelete(false)}
                            >
                                Batal
                            </Button>
                        </>
                    ) : (
                        <>
                            <label
                                htmlFor={inputId}
                                className="inline-flex h-9 cursor-pointer items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium shadow-xs hover:bg-accent has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50 has-disabled:pointer-events-none has-disabled:opacity-50"
                            >
                                {picker}
                                <RefreshCw className="size-4" />
                                Ganti
                            </label>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="h-9 text-destructive hover:text-destructive"
                                disabled={busy}
                                onClick={() => setConfirmDelete(true)}
                            >
                                {phase === 'deleting' ? (
                                    <LoaderCircle className="animate-spin" />
                                ) : (
                                    <Trash2 />
                                )}
                                Hapus
                            </Button>
                        </>
                    )}
                </div>
            )}

            {phase === 'error' && error && (
                <div className="flex flex-wrap items-center gap-2">
                    <p
                        id={errorId}
                        role="alert"
                        className="flex flex-1 items-start gap-1.5 text-sm text-red-600 dark:text-red-400"
                    >
                        <CircleAlert className="mt-0.5 size-4 shrink-0" />
                        {error}
                    </p>
                    {retryFile && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="h-9"
                            onClick={() => void upload(retryFile)}
                        >
                            <RefreshCw />
                            Coba lagi
                        </Button>
                    )}
                </div>
            )}

            {children}
        </li>
    );
}
