import { Input } from '@/components/ui/input';
import { REGION_LEVELS } from '@/lib/application-form';
import type { AddressPrefix, FieldName } from '@/types';
import { describedBy, Field } from './fields';
import RegionCombobox from './region-combobox';
import type { StepProps } from './step-props';

type Props = Pick<StepProps, 'data' | 'setField' | 'errors'> & {
    prefix: AddressPrefix;
    regionNames: Record<string, string>;
    /** Simpan nama wilayah yang dipilih (untuk ringkasan di langkah 4). */
    onRegionName: (code: string, name: string) => void;
};

/**
 * Alamat berjenjang (K-29): provinsi → kab/kota → kecamatan → desa/kelurahan,
 * lalu RT, RW, dan detail alamat. Mengganti tingkat atas mengosongkan tingkat
 * di bawahnya, supaya tidak tersimpan kombinasi wilayah yang tidak cocok.
 */
export default function AddressFields({
    prefix,
    data,
    setField,
    errors,
    regionNames,
    onRegionName,
}: Props) {
    const field = (part: string) => `${prefix}_${part}` as FieldName;
    const text = (part: string) => String(data[field(part)] ?? '');

    const digits = (part: 'rt' | 'rw') => (
        <Field
            id={field(part)}
            label={part.toUpperCase()}
            error={errors[field(part)]}
        >
            <Input
                id={field(part)}
                name={field(part)}
                className="h-11 font-mono"
                inputMode="numeric"
                autoComplete="off"
                placeholder="001"
                maxLength={3}
                value={text(part)}
                onChange={(event) =>
                    setField(
                        field(part),
                        event.target.value.replace(/\D/g, '').slice(0, 3),
                    )
                }
                {...describedBy(field(part), errors[field(part)])}
            />
        </Field>
    );

    return (
        <div className="grid gap-4">
            <div className="grid gap-4 sm:grid-cols-2">
                {REGION_LEVELS.map((level, index) => {
                    const name = field(level.part);
                    const value = text(level.part);
                    const parentLevel = REGION_LEVELS[index - 1];
                    const parent = parentLevel ? text(parentLevel.part) : null;
                    const enabled = parent === null || parent !== '';

                    return (
                        <Field
                            key={level.part}
                            id={name}
                            label={level.label}
                            error={errors[name]}
                        >
                            <RegionCombobox
                                id={name}
                                value={value}
                                parent={parent}
                                enabled={enabled}
                                selectedName={
                                    value ? regionNames[value] : undefined
                                }
                                placeholder={level.placeholder}
                                disabledPlaceholder={`Pilih ${parentLevel?.label.toLowerCase() ?? ''} dulu`}
                                searchPlaceholder={level.search}
                                invalid={Boolean(errors[name])}
                                describedBy={
                                    errors[name] ? `${name}-error` : undefined
                                }
                                onSelect={(code, regionName) => {
                                    onRegionName(code, regionName);

                                    if (code === value) {
                                        return;
                                    }

                                    setField(name, code);

                                    for (const lower of REGION_LEVELS.slice(
                                        index + 1,
                                    )) {
                                        if (text(lower.part) !== '') {
                                            setField(field(lower.part), '');
                                        }
                                    }
                                }}
                            />
                        </Field>
                    );
                })}
            </div>

            <div className="grid grid-cols-2 gap-4 sm:grid-cols-[6.5rem_6.5rem_1fr]">
                {digits('rt')}
                {digits('rw')}
                <Field
                    id={field('address')}
                    label="Jalan, dusun, nomor rumah"
                    error={errors[field('address')]}
                    hint="Contoh: Jl. Melati No. 12, Dusun Krajan"
                    className="col-span-2 sm:col-span-1"
                >
                    <Input
                        id={field('address')}
                        name={field('address')}
                        className="h-11"
                        maxLength={200}
                        autoComplete="off"
                        value={text('address')}
                        onChange={(event) =>
                            setField(field('address'), event.target.value)
                        }
                        {...describedBy(
                            field('address'),
                            errors[field('address')],
                            true,
                        )}
                    />
                </Field>
            </div>
        </div>
    );
}
