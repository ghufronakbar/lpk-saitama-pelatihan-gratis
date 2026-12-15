import { CircleDashed, FileText, Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { CONDITIONS } from '@/lib/application-form';
import { formatDate } from '@/lib/date';
import { isPdf } from '@/lib/documents';
import { formatPhone } from '@/lib/phone';
import { cn } from '@/lib/utils';
import type {
    AddressPrefix,
    ApplicationFormData,
    DocumentSlot,
    FormOptions,
    User,
} from '@/types';

type Props = {
    data: ApplicationFormData;
    documents: DocumentSlot[];
    options: FormOptions;
    user: Pick<User, 'name' | 'email' | 'phone'>;
    /** Tanpa onEdit (ruang tunggu, dashboard), tombol "Ubah" tidak tampil. */
    onEdit?: (step: number) => void;
    /** Dashboard admin menampilkan berkas di galeri tersendiri. */
    showDocuments?: boolean;
    /** Sorot jawaban "Ya" pada pertanyaan kesehatan (dashboard admin). */
    highlightYes?: boolean;
};

const labelOf = (options: { value: string; label: string }[], value: string) =>
    options.find((option) => option.value === value)?.label ?? '';

const yesNo = (value: boolean | null, note: string) => {
    if (value === null) {
        return '';
    }

    return value ? (note ? `Ya, ${note}` : 'Ya') : 'Tidak';
};

/** Nilai desimal ditampilkan dengan koma (55,5). */
const decimal = (value: string) => value.replace('.', ',');

/**
 * Alamat tiga baris: "Jl. Melati No. 12, RT 001/RW 002",
 * "Sukamaju, Kec. Mertoyudan", "Kabupaten Magelang, Jawa Tengah".
 */
const addressText = (
    data: ApplicationFormData,
    prefix: AddressPrefix,
    names: Record<string, string>,
) => {
    const name = (code: string) => (code ? (names[code] ?? '') : '');
    const rt = data[`${prefix}_rt`];
    const rw = data[`${prefix}_rw`];
    const district = name(data[`${prefix}_district_code`]);

    return [
        [
            data[`${prefix}_address`],
            [rt && `RT ${rt}`, rw && `RW ${rw}`].filter(Boolean).join('/'),
        ],
        [name(data[`${prefix}_village_code`]), district && `Kec. ${district}`],
        [
            name(data[`${prefix}_city_code`]),
            name(data[`${prefix}_province_code`]),
        ],
    ]
        .map((line) => line.filter(Boolean).join(', '))
        .filter(Boolean)
        .join('\n');
};

/** Ringkasan read-only seluruh isian, dipakai di langkah 4, ruang tunggu, dan dashboard admin. */
export default function ApplicationSummary({
    data,
    documents,
    options,
    user,
    onEdit,
    showDocuments = true,
    highlightYes = false,
}: Props) {
    const eyes = [
        ['Minus', data.eye_minus],
        ['Silinder', data.eye_cylinder],
        ['Plus', data.eye_plus],
    ]
        .filter(([, value]) => Number(value.replace(',', '.')) > 0)
        .map(([label, value]) => `${label} ${decimal(value)}`)
        .join(', ');

    return (
        <div className="grid gap-4">
            <Section title="Data Pribadi" step={1} onEdit={onEdit}>
                <Row label="Nama lengkap" value={user.name} />
                <Row
                    label="Nomor WhatsApp"
                    value={formatPhone(user.phone ?? '')}
                />
                <Row label="Email" value={user.email} />
                <Row
                    label="Kode referral"
                    value={
                        options.referral
                            ? `${options.referral.code} (${options.referral.name})`
                            : 'Tidak ada'
                    }
                />
                <Row label="NIK" value={data.nik} mono />
                <Row
                    label="Tempat, tanggal lahir"
                    value={[data.birth_place, formatDate(data.birth_date)]
                        .filter(Boolean)
                        .join(', ')}
                />
                <Row
                    label="Jenis kelamin"
                    value={labelOf(options.gender, data.gender)}
                />
                <Row
                    label="Pendidikan terakhir"
                    value={labelOf(options.education, data.education)}
                />
                <Row label="Asal sekolah/kampus" value={data.school_name} />
                <Row
                    label="Alamat sesuai KTP"
                    value={addressText(data, 'ktp', options.regionNames)}
                />
                <Row
                    label="Alamat domisili"
                    value={
                        data.domicile_same_as_ktp
                            ? 'Sama dengan alamat KTP'
                            : addressText(data, 'domicile', options.regionNames)
                    }
                />
            </Section>

            <Section title="Fisik" step={2} onEdit={onEdit}>
                <Row
                    label="Tinggi / berat badan"
                    value={
                        data.height_cm && data.weight_kg
                            ? `${data.height_cm} cm / ${decimal(data.weight_kg)} kg`
                            : ''
                    }
                />
                {CONDITIONS.map((condition) => (
                    <Row
                        key={condition.name}
                        label={condition.summary}
                        value={yesNo(
                            data[condition.name],
                            data[condition.note],
                        )}
                        highlight={
                            highlightYes && data[condition.name] === true
                        }
                    />
                ))}
                <Row
                    label="Kondisi mata"
                    value={
                        data.has_eye_condition === null
                            ? ''
                            : data.has_eye_condition
                              ? `Ya${eyes ? `, ${eyes}` : ''}`
                              : 'Tidak'
                    }
                    highlight={highlightYes && data.has_eye_condition === true}
                />
            </Section>

            <Section title="Berkas" step={3} onEdit={onEdit}>
                <Row
                    label="Nomor BPJS Kesehatan"
                    value={data.bpjs_number}
                    mono
                />
                {showDocuments &&
                    documents.map((document) => (
                        <div
                            key={document.type}
                            className="flex items-center gap-3 py-2 text-sm"
                        >
                            {document.file ? (
                                <a
                                    href={document.file.url}
                                    target="_blank"
                                    rel="noopener"
                                    className="shrink-0 overflow-hidden rounded border bg-background"
                                    aria-label={`Lihat ${document.label}`}
                                >
                                    {isPdf(document.file.mime) ? (
                                        <span className="flex size-11 items-center justify-center text-red-700 dark:text-red-400">
                                            <FileText className="size-5" />
                                        </span>
                                    ) : (
                                        <img
                                            src={document.file.url}
                                            alt=""
                                            loading="lazy"
                                            className="size-11 object-cover"
                                        />
                                    )}
                                </a>
                            ) : (
                                <span className="flex size-11 shrink-0 items-center justify-center rounded border border-dashed text-muted-foreground">
                                    <CircleDashed className="size-5" />
                                </span>
                            )}
                            <div className="grid min-w-0 gap-0.5">
                                <span className="font-medium">
                                    {document.label}
                                </span>
                                {document.file ? (
                                    <span className="truncate text-xs text-muted-foreground">
                                        {document.file.name}
                                    </span>
                                ) : (
                                    <span className="text-xs text-destructive italic">
                                        Belum diupload
                                    </span>
                                )}
                            </div>
                        </div>
                    ))}
            </Section>
        </div>
    );
}

function Section({
    title,
    step,
    onEdit,
    children,
}: {
    title: string;
    step: number;
    onEdit?: (step: number) => void;
    children: ReactNode;
}) {
    return (
        <section className="rounded-lg border">
            <header className="flex items-center justify-between gap-2 border-b px-4 py-2">
                <h3 className="font-semibold">{title}</h3>
                {onEdit && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onEdit(step)}
                        aria-label={`Ubah ${title}`}
                    >
                        <Pencil />
                        Ubah
                    </Button>
                )}
            </header>
            <dl className="@container divide-y px-4">{children}</dl>
        </section>
    );
}

function Row({
    label,
    value,
    mono,
    highlight,
}: {
    label: string;
    value: string;
    mono?: boolean;
    highlight?: boolean;
}) {
    return (
        <div
            className={cn(
                'grid gap-0.5 py-2 text-sm @lg:grid-cols-[12rem_minmax(0,1fr)] @lg:gap-4',
                highlight &&
                    '-mx-4 bg-sun-100/70 px-4 font-medium dark:bg-sun-400/10',
            )}
        >
            <dt className="text-muted-foreground">{label}</dt>
            <dd
                className={cn(
                    'break-words whitespace-pre-line',
                    mono && 'font-mono',
                    !value && 'text-destructive italic',
                )}
            >
                {value || 'Belum diisi'}
            </dd>
        </div>
    );
}
