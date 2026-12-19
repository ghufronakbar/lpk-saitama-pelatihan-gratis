import {
    ArrowRight,
    Circle,
    CircleCheck,
    CircleDot,
    ExternalLink,
    Megaphone,
} from 'lucide-react';
import type { ElementType, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { AnnouncementContent, AnnouncementProgress } from '@/types';

type Props = {
    content: Pick<AnnouncementContent, 'title' | 'body' | 'image' | 'cta'>;
    /** Null = formulir sudah dikirim, checklist tidak ditampilkan. */
    progress: AnnouncementProgress | null;
    /** DialogTitle/DialogDescription di popup; elemen biasa di pratinjau admin. */
    Title?: ElementType;
    Description?: ElementType;
    onContinue?: () => void;
    onCta?: () => void;
    onClose?: () => void;
};

/**
 * Isi popup pengumuman (K-52): poster, judul, teks, checklist formulir
 * untuk yang belum mengirim, lalu tombol. Dipakai popup peserta dan
 * pratinjau di dashboard admin, jadi tampilannya selalu sama.
 */
export default function AnnouncementView({
    content,
    progress,
    Title = 'h2',
    Description = 'p',
    onContinue,
    onCta,
    onClose,
}: Props) {
    const { title, body, image, cta } = content;

    return (
        <div className="grid">
            {image && (
                <img
                    src={image.url}
                    width={image.width ?? undefined}
                    height={image.height ?? undefined}
                    alt={`Poster: ${title}`}
                    className="max-h-[45dvh] w-full rounded-t-lg bg-navy-50 object-contain dark:bg-navy-950"
                />
            )}

            <div className="grid gap-5 px-5 pt-5 pb-4 sm:px-6 sm:pt-6">
                <div className={cn('grid gap-2', !image && 'pr-6')}>
                    <p className="inline-flex items-center gap-1.5 text-xs font-bold tracking-wide text-royal-600 uppercase dark:text-royal-300">
                        <Megaphone className="size-3.5" aria-hidden />
                        Pengumuman
                    </p>
                    <Title className="text-xl leading-snug font-bold text-balance text-navy-900 dark:text-white">
                        {title}
                    </Title>
                    {body && (
                        <Description className="text-sm leading-relaxed whitespace-pre-line text-neutral-700 dark:text-neutral-300">
                            {body}
                        </Description>
                    )}
                </div>

                {progress && <ProgressChecklist progress={progress} />}
            </div>

            {/* Menempel di bawah popup: tombol utama tetap terlihat walau poster panjang. */}
            <div className="sticky bottom-0 grid gap-2 border-t bg-background px-5 py-4 sm:flex sm:flex-row-reverse sm:flex-wrap sm:px-6">
                {progress && (
                    <Button
                        size="lg"
                        className="sm:flex-1"
                        onClick={onContinue}
                    >
                        Lanjutkan pendaftaran
                        <ArrowRight />
                    </Button>
                )}
                {cta && (
                    <CtaButton cta={cta} primary={!progress} onClick={onCta} />
                )}
                {!progress && (
                    <Button
                        size="lg"
                        variant={cta ? 'ghost' : 'default'}
                        className="sm:flex-1"
                        onClick={onClose}
                    >
                        {cta ? 'Tutup' : 'Mengerti'}
                    </Button>
                )}
            </div>
        </div>
    );
}

function isExternal(url: string): boolean {
    try {
        return (
            new URL(url, window.location.href).origin !== window.location.origin
        );
    } catch {
        return true;
    }
}

function CtaButton({
    cta,
    primary,
    onClick,
}: {
    cta: { label: string; url: string };
    primary: boolean;
    onClick?: () => void;
}) {
    const external = isExternal(cta.url);

    return (
        <Button
            asChild
            size="lg"
            variant={primary ? 'default' : 'outline'}
            className="sm:flex-1"
        >
            <a
                href={cta.url}
                target={external ? '_blank' : undefined}
                rel={external ? 'noopener noreferrer' : undefined}
                onClick={onClick}
            >
                {cta.label}
                {external && (
                    <>
                        <ExternalLink aria-hidden />
                        <span className="sr-only">(membuka tab baru)</span>
                    </>
                )}
            </a>
        </Button>
    );
}

const CHECKLIST: { step: number; label: string }[] = [
    { step: 1, label: 'Isi data pribadi' },
    { step: 2, label: 'Isi data fisik' },
    { step: 3, label: 'Upload berkas' },
    { step: 4, label: 'Periksa & kirim formulir' },
];

/** Langkah formulir yang sudah dan belum selesai, mengikuti current_step. */
function ProgressChecklist({ progress }: { progress: AnnouncementProgress }) {
    const done = Math.min(Math.max(progress.current_step - 1, 0), 3);
    const percent = Math.round((done / CHECKLIST.length) * 100);

    return (
        <section
            aria-labelledby="announcement-progress-title"
            className="rounded-xl border border-sun-400 bg-sun-100/60 p-4 dark:border-navy-700 dark:bg-navy-900"
        >
            <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                <h3
                    id="announcement-progress-title"
                    className="text-sm font-bold text-navy-900 dark:text-white"
                >
                    Lengkapi pendaftaranmu
                </h3>
                <p className="text-xs font-semibold text-navy-700 dark:text-sun-400">
                    {done} dari {CHECKLIST.length} langkah selesai
                </p>
            </div>
            <div
                className="mt-2 h-1.5 overflow-hidden rounded-full bg-white dark:bg-navy-950"
                aria-hidden
            >
                <div
                    className="h-full rounded-full bg-navy-700 transition-[width] dark:bg-sun-400"
                    style={{ width: `${percent}%` }}
                />
            </div>

            <ol className="mt-3 grid gap-2.5">
                {CHECKLIST.map(({ step, label }) => (
                    <ChecklistItem
                        key={step}
                        state={
                            step <= done
                                ? 'done'
                                : step === done + 1
                                  ? 'current'
                                  : 'todo'
                        }
                        detail={
                            step === 3 && step > done
                                ? `${progress.documents_uploaded} dari ${progress.documents_total} berkas sudah diupload`
                                : undefined
                        }
                    >
                        {label}
                    </ChecklistItem>
                ))}
            </ol>

            <p className="mt-3 text-xs text-neutral-600 dark:text-neutral-400">
                Pendaftaranmu baru tercatat setelah formulir dikirim.
            </p>
        </section>
    );
}

function ChecklistItem({
    state,
    detail,
    children,
}: {
    state: 'done' | 'current' | 'todo';
    detail?: string;
    children: ReactNode;
}) {
    const Icon =
        state === 'done'
            ? CircleCheck
            : state === 'current'
              ? CircleDot
              : Circle;

    return (
        <li className="flex gap-2.5 text-sm">
            <Icon
                aria-hidden
                className={cn(
                    'mt-0.5 size-4 shrink-0',
                    state === 'done' &&
                        'text-emerald-600 dark:text-emerald-400',
                    state === 'current' && 'text-navy-700 dark:text-sun-400',
                    state === 'todo' && 'text-neutral-400',
                )}
            />
            <span
                className={cn(
                    state === 'done' &&
                        'text-neutral-500 line-through dark:text-neutral-400',
                    state === 'current' &&
                        'font-semibold text-navy-900 dark:text-white',
                    state === 'todo' &&
                        'text-neutral-700 dark:text-neutral-300',
                )}
            >
                {children}
                <span className="sr-only">
                    {state === 'done' ? ' (selesai)' : ' (belum)'}
                </span>
                {detail && (
                    <span className="block text-xs font-normal text-neutral-600 no-underline dark:text-neutral-400">
                        {detail}
                    </span>
                )}
            </span>
        </li>
    );
}
