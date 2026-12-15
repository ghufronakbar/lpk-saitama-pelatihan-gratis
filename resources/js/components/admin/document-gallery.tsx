import {
    ChevronLeft,
    ChevronRight,
    CircleDashed,
    Download,
    ExternalLink,
    FileText,
} from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatSize, isPdf } from '@/lib/documents';
import type { DocumentSlot } from '@/types';

/** `?v=…` sudah ada di URL pratinjau, jadi parameter unduh ditambahkan dengan &. */
const downloadUrl = (url: string) =>
    `${url}${url.includes('?') ? '&' : '?'}download=1`;

/**
 * Lima berkas pendaftar. Gambar dibuka di lightbox (bisa geser ke berkas gambar
 * berikutnya), PDF dibuka di tab baru. Setiap berkas punya tombol unduh.
 */
export default function DocumentGallery({
    documents,
}: {
    documents: DocumentSlot[];
}) {
    const images = documents.filter(
        (document) => document.file && !isPdf(document.file.mime),
    );
    const [openType, setOpenType] = useState<string | null>(null);
    const openIndex = images.findIndex(
        (document) => document.type === openType,
    );
    const current = openIndex >= 0 ? images[openIndex] : null;
    const uploaded = documents.filter((document) => document.file).length;

    const move = (step: number) => {
        const next = images[(openIndex + step + images.length) % images.length];
        setOpenType(next.type);
    };

    return (
        <section className="rounded-lg border">
            <header className="flex items-center justify-between gap-2 border-b px-4 py-2">
                <h3 className="font-semibold">Berkas</h3>
                <span className="text-sm text-muted-foreground">
                    {uploaded} dari {documents.length}
                </span>
            </header>

            {/* Jumlah kolom mengikuti lebar panel (bukan lebar layar). */}
            <ul className="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-3 p-4">
                {documents.map((document) => (
                    <li
                        key={document.type}
                        className="grid min-w-0 grid-cols-1 content-start gap-1.5"
                    >
                        {document.file ? (
                            <>
                                {isPdf(document.file.mime) ? (
                                    <a
                                        href={document.file.url}
                                        target="_blank"
                                        rel="noopener"
                                        className="flex aspect-[4/3] flex-col items-center justify-center gap-1 rounded-md border bg-muted/40 text-red-700 hover:bg-muted dark:text-red-400"
                                        aria-label={`Buka ${document.label} (PDF) di tab baru`}
                                    >
                                        <FileText className="size-8" />
                                        <span className="text-xs font-medium">
                                            PDF
                                        </span>
                                    </a>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setOpenType(document.type)
                                        }
                                        className="block w-full overflow-hidden rounded-md border bg-muted/40 outline-none hover:opacity-90 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        aria-label={`Perbesar ${document.label}`}
                                    >
                                        <img
                                            src={document.file.url}
                                            alt=""
                                            loading="lazy"
                                            className="aspect-[4/3] w-full object-cover"
                                        />
                                    </button>
                                )}
                                <div className="flex items-start justify-between gap-1">
                                    <div className="min-w-0">
                                        <p className="text-sm leading-snug font-medium">
                                            {document.label}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {formatSize(document.file.size)}
                                        </p>
                                    </div>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-8 shrink-0"
                                        asChild
                                    >
                                        <a
                                            href={downloadUrl(
                                                document.file.url,
                                            )}
                                            aria-label={`Unduh ${document.label}`}
                                        >
                                            <Download />
                                        </a>
                                    </Button>
                                </div>
                            </>
                        ) : (
                            <>
                                <div className="flex aspect-[4/3] items-center justify-center rounded-md border border-dashed text-muted-foreground">
                                    <CircleDashed className="size-6" />
                                </div>
                                <div>
                                    <p className="text-sm leading-snug font-medium">
                                        {document.label}
                                    </p>
                                    <p className="text-xs text-destructive italic">
                                        Belum diupload
                                    </p>
                                </div>
                            </>
                        )}
                    </li>
                ))}
            </ul>

            <Dialog
                open={current !== null}
                onOpenChange={(open) => !open && setOpenType(null)}
            >
                <DialogContent
                    className="grid max-w-[calc(100%-1rem)] gap-3 p-3 sm:max-w-4xl sm:p-4"
                    onKeyDown={(event) => {
                        if (images.length > 1 && event.key === 'ArrowRight') {
                            move(1);
                        }

                        if (images.length > 1 && event.key === 'ArrowLeft') {
                            move(-1);
                        }
                    }}
                >
                    {current?.file && (
                        <>
                            <div className="pr-8">
                                <DialogTitle>{current.label}</DialogTitle>
                                <DialogDescription>
                                    {current.file.name} ·{' '}
                                    {formatSize(current.file.size)}
                                </DialogDescription>
                            </div>

                            <div className="relative flex items-center justify-center rounded-md bg-muted/60">
                                <img
                                    src={current.file.url}
                                    alt={current.label}
                                    className="max-h-[70vh] w-auto max-w-full object-contain"
                                />
                                {images.length > 1 && (
                                    <>
                                        <Button
                                            variant="secondary"
                                            size="icon"
                                            className="absolute left-2 rounded-full shadow"
                                            onClick={() => move(-1)}
                                            aria-label="Berkas sebelumnya"
                                        >
                                            <ChevronLeft />
                                        </Button>
                                        <Button
                                            variant="secondary"
                                            size="icon"
                                            className="absolute right-2 rounded-full shadow"
                                            onClick={() => move(1)}
                                            aria-label="Berkas berikutnya"
                                        >
                                            <ChevronRight />
                                        </Button>
                                    </>
                                )}
                            </div>

                            <div className="flex flex-wrap justify-end gap-2">
                                <Button variant="outline" asChild>
                                    <a
                                        href={current.file.url}
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <ExternalLink />
                                        Buka di tab baru
                                    </a>
                                </Button>
                                <Button asChild>
                                    <a href={downloadUrl(current.file.url)}>
                                        <Download />
                                        Unduh
                                    </a>
                                </Button>
                            </div>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </section>
    );
}
