import { Head, router, useForm } from '@inertiajs/react';
import type { Page } from '@inertiajs/core';
import { ImagePlus, Power, PowerOff, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import AnnouncementView from '@/components/announcement/announcement-view';
import { describedBy, Field, Textarea } from '@/components/form/fields';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatDateTime } from '@/lib/date';
import { cn } from '@/lib/utils';
import { status as statusRoute, update } from '@/routes/dashboard/announcement';
import type { AdminAnnouncement, AnnouncementProgress } from '@/types';

type Limits = {
    title: number;
    body: number;
    cta_label: number;
    image_kilobytes: number;
};

type Props = {
    announcement: AdminAnnouncement | null;
    limits: Limits;
};

type FormValues = {
    title: string;
    body: string;
    cta_label: string;
    cta_url: string;
    image: File | null;
    remove_image: boolean;
};

/** Contoh progres untuk pratinjau "belum kirim formulir". */
const SAMPLE_PROGRESS: AnnouncementProgress = {
    current_step: 3,
    documents_uploaded: 2,
    documents_total: 5,
};

function toValues(announcement: AdminAnnouncement | null): FormValues {
    return {
        title: announcement?.title ?? '',
        body: announcement?.body ?? '',
        cta_label: announcement?.cta?.label ?? '',
        cta_url: announcement?.cta?.url ?? '',
        image: null,
        remove_image: false,
    };
}

/** URL sementara untuk pratinjau file yang dipilih, dilepas saat diganti. */
function useObjectUrl(file: File | null): string | null {
    const url = useMemo(
        () => (file ? URL.createObjectURL(file) : null),
        [file],
    );

    useEffect(() => {
        return () => {
            if (url) {
                URL.revokeObjectURL(url);
            }
        };
    }, [url]);

    return url;
}

/** Popup pengumuman untuk peserta: isi, gambar, tombol, dan status aktif (K-52). */
export default function AnnouncementEdit({ announcement, limits }: Props) {
    const form = useForm<FormValues>(toValues(announcement));
    const { data, setData, errors, processing } = form;
    const fileInput = useRef<HTMLInputElement>(null);
    const newImageUrl = useObjectUrl(data.image);
    const [previewAs, setPreviewAs] = useState<'draft' | 'submitted'>('draft');

    const image = newImageUrl
        ? { url: newImageUrl, width: null, height: null }
        : data.remove_image
          ? null
          : (announcement?.image ?? null);
    const cta =
        data.cta_label.trim() && data.cta_url.trim()
            ? { label: data.cta_label.trim(), url: data.cta_url.trim() }
            : null;

    const pickImage = (file: File | undefined) => {
        if (!file) {
            return;
        }

        if (file.size > limits.image_kilobytes * 1024) {
            form.setError('image', 'Ukuran gambar maksimal 5 MB.');

            return;
        }

        form.clearErrors('image');
        setData((previous) => ({
            ...previous,
            image: file,
            remove_image: false,
        }));
    };

    const removeImage = () => {
        form.clearErrors('image');
        setData((previous) => ({
            ...previous,
            image: null,
            remove_image: Boolean(announcement?.image),
        }));

        if (fileInput.current) {
            fileInput.current.value = '';
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.post(update.url(), {
            preserveScroll: true,
            preserveState: true,
            forceFormData: true,
            onSuccess: (page: Page) => {
                // Ambil nilai yang sudah dirapikan server sebagai titik awal baru.
                const values = toValues(
                    (page.props as unknown as Props).announcement,
                );
                form.setDefaults(values);
                setData(values);

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    return (
        <>
            <Head title="Pengumuman" />

            <div className="grid gap-5 p-4 md:p-6">
                <header className="grid gap-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Pengumuman
                    </h1>
                    <p className="max-w-prose text-sm text-muted-foreground">
                        Popup untuk peserta. Muncul setiap kali peserta login
                        atau selesai daftar, dan muncul sekali lagi setiap kali
                        isinya diubah. Peserta yang belum mengirim formulir juga
                        melihat checklist langkah yang belum selesai.
                    </p>
                </header>

                <StatusCard
                    announcement={announcement}
                    unsaved={form.isDirty}
                />

                <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-start xl:grid-cols-[minmax(0,1fr)_24rem]">
                    <form
                        onSubmit={submit}
                        className="grid gap-5 rounded-xl border bg-card p-4 sm:p-5"
                        noValidate
                    >
                        <Field
                            id="announcement-title"
                            label="Judul"
                            error={errors.title}
                        >
                            <Input
                                id="announcement-title"
                                value={data.title}
                                onChange={(event) =>
                                    setData('title', event.target.value)
                                }
                                maxLength={limits.title}
                                required
                                autoComplete="off"
                                placeholder="Mis. Jadwal penting Gelombang 1"
                                {...describedBy(
                                    'announcement-title',
                                    errors.title,
                                )}
                            />
                        </Field>

                        <Field
                            id="announcement-body"
                            label="Isi"
                            error={errors.body}
                            hint={
                                <span className="flex justify-between gap-3">
                                    <span>
                                        Baris baru tampil apa adanya. Boleh
                                        kosong jika ada gambar.
                                    </span>
                                    <span className="tabular-nums">
                                        {data.body.length}/{limits.body}
                                    </span>
                                </span>
                            }
                        >
                            <Textarea
                                id="announcement-body"
                                rows={6}
                                value={data.body}
                                onChange={(event) =>
                                    setData('body', event.target.value)
                                }
                                maxLength={limits.body}
                                placeholder={
                                    'Penutupan pendaftaran: 25 Desember 2026\nSeleksi: 28 Desember 2026'
                                }
                                {...describedBy(
                                    'announcement-body',
                                    errors.body,
                                    true,
                                )}
                            />
                        </Field>

                        <ImageField
                            imageUrl={image?.url ?? null}
                            isNew={data.image !== null}
                            error={errors.image}
                            inputRef={fileInput}
                            onPick={pickImage}
                            onRemove={removeImage}
                        />

                        <fieldset className="grid gap-3">
                            <legend className="mb-3 text-sm font-medium">
                                Tombol
                                <span className="ml-1 font-normal text-muted-foreground">
                                    (opsional)
                                </span>
                            </legend>
                            <div className="grid gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                                <Field
                                    id="announcement-cta-label"
                                    label="Teks tombol"
                                    error={errors.cta_label}
                                >
                                    <Input
                                        id="announcement-cta-label"
                                        value={data.cta_label}
                                        onChange={(event) =>
                                            setData(
                                                'cta_label',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={limits.cta_label}
                                        autoComplete="off"
                                        placeholder="Mis. Gabung grup WhatsApp"
                                        {...describedBy(
                                            'announcement-cta-label',
                                            errors.cta_label,
                                        )}
                                    />
                                </Field>
                                <Field
                                    id="announcement-cta-url"
                                    label="Link"
                                    error={errors.cta_url}
                                >
                                    <Input
                                        id="announcement-cta-url"
                                        type="url"
                                        inputMode="url"
                                        value={data.cta_url}
                                        onChange={(event) =>
                                            setData(
                                                'cta_url',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={500}
                                        autoComplete="off"
                                        placeholder="https://chat.whatsapp.com/…"
                                        {...describedBy(
                                            'announcement-cta-url',
                                            errors.cta_url,
                                        )}
                                    />
                                </Field>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Kosongkan keduanya jika tidak perlu tombol. Link
                                ke situs lain dibuka di tab baru.
                            </p>
                        </fieldset>

                        <div className="flex flex-wrap items-center justify-end gap-3 border-t pt-4">
                            <p className="mr-auto text-xs text-muted-foreground">
                                {form.isDirty
                                    ? announcement?.is_active
                                        ? 'Ada perubahan. Setelah disimpan, peserta yang sedang login melihat popup ini lagi.'
                                        : 'Ada perubahan yang belum disimpan.'
                                    : 'Semua perubahan sudah disimpan.'}
                            </p>
                            <Button
                                type="submit"
                                disabled={processing || !form.isDirty}
                            >
                                {processing && <Spinner />}
                                Simpan
                            </Button>
                        </div>
                    </form>

                    <aside
                        className="grid gap-3 lg:sticky lg:top-4"
                        aria-labelledby="announcement-preview-title"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2
                                id="announcement-preview-title"
                                className="text-sm font-semibold"
                            >
                                Pratinjau
                            </h2>
                            <ToggleGroup
                                type="single"
                                size="sm"
                                variant="outline"
                                value={previewAs}
                                onValueChange={(value) =>
                                    value &&
                                    setPreviewAs(value as 'draft' | 'submitted')
                                }
                                aria-label="Pratinjau sebagai"
                            >
                                <ToggleGroupItem value="draft" className="px-3">
                                    Belum kirim
                                </ToggleGroupItem>
                                <ToggleGroupItem
                                    value="submitted"
                                    className="px-3"
                                >
                                    Sudah kirim
                                </ToggleGroupItem>
                            </ToggleGroup>
                        </div>

                        <div className="overflow-hidden rounded-lg border bg-background shadow-lg">
                            <AnnouncementView
                                content={{
                                    title:
                                        data.title.trim() || 'Judul pengumuman',
                                    body: data.body.trim() || null,
                                    image,
                                    cta,
                                }}
                                progress={
                                    previewAs === 'draft'
                                        ? SAMPLE_PROGRESS
                                        : null
                                }
                                Title="h3"
                            />
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {previewAs === 'draft'
                                ? 'Contoh peserta yang sudah mengisi data pribadi dan fisik, dan baru mengupload 2 berkas.'
                                : 'Peserta yang sudah mengirim formulir tidak melihat checklist.'}
                        </p>
                    </aside>
                </div>
            </div>
        </>
    );
}

function StatusCard({
    announcement,
    unsaved,
}: {
    announcement: AdminAnnouncement | null;
    unsaved: boolean;
}) {
    const [processing, setProcessing] = useState(false);
    const active = announcement?.is_active ?? false;

    const toggle = () => {
        router.patch(
            statusRoute.url(),
            { active: !active },
            {
                preserveScroll: true,
                // Isian yang belum disimpan tetap ada.
                preserveState: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <section
            className={cn(
                'flex flex-wrap items-center gap-x-4 gap-y-3 rounded-xl border p-4 sm:p-5',
                active
                    ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950/40'
                    : 'bg-card',
            )}
            aria-labelledby="announcement-status-title"
        >
            <span
                aria-hidden
                className={cn(
                    'size-3 shrink-0 rounded-full',
                    active
                        ? 'bg-emerald-500 ring-4 ring-emerald-500/20'
                        : 'bg-neutral-400',
                )}
            />
            <div className="grid min-w-0 flex-1 gap-0.5">
                <h2 id="announcement-status-title" className="font-semibold">
                    {announcement === null
                        ? 'Belum ada pengumuman'
                        : active
                          ? 'Popup aktif'
                          : 'Popup nonaktif'}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {announcement === null
                        ? 'Isi dan simpan pengumuman di bawah, lalu aktifkan.'
                        : active
                          ? 'Peserta melihatnya setelah login atau daftar.'
                          : 'Peserta tidak melihat popup. Isinya tetap tersimpan.'}
                    {announcement?.updated_at && (
                        <>
                            {' '}
                            Terakhir diubah{' '}
                            {formatDateTime(announcement.updated_at)}
                            {announcement.updated_by &&
                                ` oleh ${announcement.updated_by}`}
                            .
                        </>
                    )}
                </p>
                {unsaved && announcement !== null && (
                    <p className="text-xs text-amber-700 dark:text-amber-400">
                        Ada perubahan isi yang belum disimpan. Tombol ini hanya
                        mengubah status, bukan isi.
                    </p>
                )}
            </div>
            <Button
                variant={active ? 'outline' : 'default'}
                onClick={toggle}
                disabled={announcement === null || processing}
            >
                {processing ? <Spinner /> : active ? <PowerOff /> : <Power />}
                {active ? 'Nonaktifkan' : 'Aktifkan'}
            </Button>
        </section>
    );
}

function ImageField({
    imageUrl,
    isNew,
    error,
    inputRef,
    onPick,
    onRemove,
}: {
    imageUrl: string | null;
    isNew: boolean;
    error?: string;
    inputRef: React.RefObject<HTMLInputElement | null>;
    onPick: (file: File | undefined) => void;
    onRemove: () => void;
}) {
    return (
        <div className="grid gap-2">
            <p
                id="announcement-image-label"
                className="text-sm leading-none font-medium"
            >
                Gambar / poster
                <span className="ml-1 font-normal text-muted-foreground">
                    (opsional)
                </span>
            </p>

            <input
                ref={inputRef}
                id="announcement-image"
                type="file"
                accept="image/jpeg,image/png"
                className="sr-only"
                aria-labelledby="announcement-image-label"
                aria-describedby={
                    error
                        ? 'announcement-image-error'
                        : 'announcement-image-hint'
                }
                onChange={(event) => onPick(event.target.files?.[0])}
            />

            {imageUrl ? (
                <div className="flex flex-wrap items-center gap-3 rounded-lg border p-3">
                    <img
                        src={imageUrl}
                        alt=""
                        className="h-24 w-20 rounded-md bg-muted object-cover"
                    />
                    <div className="grid gap-2">
                        <p className="text-xs text-muted-foreground">
                            {isNew
                                ? 'Gambar baru. Tersimpan setelah klik Simpan.'
                                : 'Gambar saat ini.'}
                        </p>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => inputRef.current?.click()}
                            >
                                <ImagePlus />
                                Ganti
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="text-destructive hover:text-destructive"
                                onClick={onRemove}
                            >
                                <Trash2 />
                                Hapus
                            </Button>
                        </div>
                    </div>
                </div>
            ) : (
                <button
                    type="button"
                    onClick={() => inputRef.current?.click()}
                    className="flex flex-col items-center gap-1 rounded-lg border border-dashed px-4 py-6 text-center text-sm transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <ImagePlus
                        className="size-5 text-muted-foreground"
                        aria-hidden
                    />
                    <span className="font-medium">Pilih gambar</span>
                    <span className="text-xs text-muted-foreground">
                        JPG atau PNG, maksimal 5 MB
                    </span>
                </button>
            )}

            {!error && (
                <p
                    id="announcement-image-hint"
                    className="text-xs text-muted-foreground"
                >
                    Poster ditampilkan utuh di atas judul. Tulis juga info
                    pentingnya di kolom Isi, supaya tetap terbaca jika gambar
                    gagal dimuat.
                </p>
            )}
            <InputError id="announcement-image-error" message={error} />
        </div>
    );
}
