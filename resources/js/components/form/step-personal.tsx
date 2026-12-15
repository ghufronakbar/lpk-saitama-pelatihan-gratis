import { usePage } from '@inertiajs/react';
import { Info, TriangleAlert } from 'lucide-react';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { nikWarnings } from '@/lib/nik';
import { formatPhone } from '@/lib/phone';
import BirthDateField from './birth-date-field';
import {
    describedBy,
    Field,
    NativeSelect,
    Segmented,
    Textarea,
} from './fields';
import type { StepProps } from './step-props';

export default function StepPersonal({
    data,
    setField,
    errors,
    options,
}: StepProps) {
    const { auth } = usePage().props;
    const warnings = nikWarnings(data.nik, data.birth_date, data.gender);

    return (
        <div className="grid gap-6">
            <section
                aria-labelledby="account-heading"
                className="grid gap-3 rounded-lg bg-muted/60 p-4"
            >
                <h3 id="account-heading" className="text-sm font-semibold">
                    Data akun
                </h3>
                <dl className="grid gap-3 text-sm sm:grid-cols-3">
                    <ReadOnly label="Nama lengkap" value={auth.user.name} />
                    <ReadOnly
                        label="Nomor WhatsApp"
                        value={formatPhone(auth.user.phone ?? '')}
                    />
                    <ReadOnly label="Email" value={auth.user.email} />
                </dl>
                <p className="flex gap-1.5 text-xs text-muted-foreground">
                    <Info className="mt-px size-3.5 shrink-0" />
                    Data akun tidak bisa diubah di sini. Jika ada yang salah,
                    hubungi admin.
                </p>
            </section>

            <Field
                id="nik"
                label="NIK"
                error={errors.nik}
                hint={`16 digit, lihat di KTP atau Kartu Keluarga. ${data.nik.length}/16`}
            >
                <Input
                    id="nik"
                    name="nik"
                    className="h-11 font-mono tracking-wider"
                    inputMode="numeric"
                    autoComplete="off"
                    placeholder="3308xxxxxxxxxxxx"
                    value={data.nik}
                    onChange={(event) =>
                        setField(
                            'nik',
                            event.target.value.replace(/\D/g, '').slice(0, 16),
                        )
                    }
                    {...describedBy('nik', errors.nik, true)}
                />
            </Field>

            <div className="grid gap-6 sm:grid-cols-2">
                <Field
                    id="birth_place"
                    label="Tempat lahir"
                    error={errors.birth_place}
                >
                    <Input
                        id="birth_place"
                        name="birth_place"
                        className="h-11"
                        maxLength={100}
                        autoComplete="off"
                        placeholder="Contoh: Magelang"
                        value={data.birth_place}
                        onChange={(event) =>
                            setField('birth_place', event.target.value)
                        }
                        {...describedBy('birth_place', errors.birth_place)}
                    />
                </Field>

                <Field
                    id="birth_date"
                    label="Tanggal lahir"
                    error={errors.birth_date}
                >
                    <BirthDateField
                        id="birth_date"
                        value={data.birth_date}
                        onChange={(value) => setField('birth_date', value)}
                        invalid={Boolean(errors.birth_date)}
                        describedBy={
                            errors.birth_date ? 'birth_date-error' : undefined
                        }
                    />
                </Field>
            </div>

            <Field
                id="gender"
                label="Jenis kelamin"
                error={errors.gender}
                group
            >
                <Segmented
                    name="gender"
                    value={data.gender === '' ? null : data.gender}
                    options={options.gender}
                    onChange={(value) => setField('gender', value)}
                    error={errors.gender}
                    labelledBy="gender-label"
                />
            </Field>

            {warnings.length > 0 && (
                <div
                    role="status"
                    className="flex gap-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200"
                >
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                    <div className="grid gap-1">
                        {warnings.map((warning) => (
                            <p key={warning}>{warning}</p>
                        ))}
                        <p className="text-xs opacity-80">
                            Ini hanya pengingat. Kamu tetap bisa lanjut jika
                            datanya sudah benar.
                        </p>
                    </div>
                </div>
            )}

            <Field
                id="education"
                label="Pendidikan terakhir"
                error={errors.education}
            >
                <NativeSelect
                    id="education"
                    name="education"
                    value={data.education}
                    onChange={(event) =>
                        setField('education', event.target.value)
                    }
                    {...describedBy('education', errors.education)}
                >
                    <option value="">Pilih pendidikan terakhir</option>
                    {options.education.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </NativeSelect>
            </Field>

            <Field
                id="ktp_address"
                label="Alamat sesuai KTP"
                error={errors.ktp_address}
                hint="Tulis lengkap: jalan, RT/RW, desa/kelurahan, kecamatan, kabupaten/kota."
            >
                <Textarea
                    id="ktp_address"
                    name="ktp_address"
                    maxLength={500}
                    autoComplete="off"
                    value={data.ktp_address}
                    onChange={(event) =>
                        setField('ktp_address', event.target.value)
                    }
                    {...describedBy('ktp_address', errors.ktp_address, true)}
                />
            </Field>

            <div className="grid gap-3">
                <span className="text-sm leading-none font-medium">
                    Alamat domisili (tempat tinggal sekarang)
                </span>
                <div className="flex items-center gap-3">
                    <Checkbox
                        id="domicile_same_as_ktp"
                        className="size-5"
                        checked={data.domicile_same_as_ktp}
                        onCheckedChange={(checked) =>
                            setField('domicile_same_as_ktp', checked === true)
                        }
                    />
                    <Label
                        htmlFor="domicile_same_as_ktp"
                        className="font-normal"
                    >
                        Sama dengan alamat KTP
                    </Label>
                </div>
                {!data.domicile_same_as_ktp && (
                    <Field
                        id="domicile_address"
                        label={<span className="sr-only">Alamat domisili</span>}
                        error={errors.domicile_address}
                    >
                        <Textarea
                            id="domicile_address"
                            name="domicile_address"
                            maxLength={500}
                            autoComplete="off"
                            placeholder="Alamat tempat tinggalmu sekarang"
                            value={data.domicile_address}
                            onChange={(event) =>
                                setField('domicile_address', event.target.value)
                            }
                            {...describedBy(
                                'domicile_address',
                                errors.domicile_address,
                            )}
                        />
                    </Field>
                )}
            </div>
        </div>
    );
}

function ReadOnly({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid min-w-0 gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="truncate font-medium">{value || '-'}</dd>
        </div>
    );
}
