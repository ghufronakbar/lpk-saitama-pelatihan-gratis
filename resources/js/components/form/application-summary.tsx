import { CircleCheck, CircleDashed, Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { CONDITIONS } from '@/lib/application-form';
import { formatDate } from '@/lib/date';
import { formatPhone } from '@/lib/phone';
import { cn } from '@/lib/utils';
import type {
    ApplicationFormData,
    DocumentSlot,
    FormOptions,
    User,
} from '@/types';

type Props = {
    data: ApplicationFormData;
    documents: DocumentSlot[];
    options: FormOptions;
    user: User;
    /** Tanpa onEdit (ruang tunggu), tombol "Ubah" tidak tampil. */
    onEdit?: (step: number) => void;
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

/** Ringkasan read-only seluruh isian, dipakai di langkah 4 dan ruang tunggu. */
export default function ApplicationSummary({
    data,
    documents,
    options,
    user,
    onEdit,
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
                <Row label="Alamat sesuai KTP" value={data.ktp_address} />
                <Row
                    label="Alamat domisili"
                    value={
                        data.domicile_same_as_ktp
                            ? 'Sama dengan alamat KTP'
                            : data.domicile_address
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
                />
            </Section>

            <Section title="Berkas" step={3} onEdit={onEdit}>
                {documents.map((document) => (
                    <div
                        key={document.type}
                        className="flex items-center gap-2 py-1.5 text-sm"
                    >
                        {document.file ? (
                            <CircleCheck className="size-4 shrink-0 text-green-700 dark:text-green-400" />
                        ) : (
                            <CircleDashed className="size-4 shrink-0 text-muted-foreground" />
                        )}
                        <span className="font-medium">{document.label}</span>
                        <span className="min-w-0 truncate text-muted-foreground">
                            {document.file?.name ?? 'Belum diupload'}
                        </span>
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
            <dl className="divide-y px-4">{children}</dl>
        </section>
    );
}

function Row({
    label,
    value,
    mono,
}: {
    label: string;
    value: string;
    mono?: boolean;
}) {
    return (
        <div className="grid gap-0.5 py-2 text-sm sm:grid-cols-[12rem_1fr] sm:gap-4">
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
