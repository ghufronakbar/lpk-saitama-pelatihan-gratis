import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FormErrors, YesNo } from '@/types';
import { describedBy, Segmented, YES_NO } from './fields';

const EYE_INPUTS = [
    { name: 'eye_minus', label: 'Minus' },
    { name: 'eye_cylinder', label: 'Silinder' },
    { name: 'eye_plus', label: 'Plus' },
] as const;

type EyeName = (typeof EYE_INPUTS)[number]['name'];

type Props = {
    value: YesNo;
    onChange: (value: boolean) => void;
    values: Record<EyeName, string>;
    onValueChange: (name: EyeName, value: string) => void;
    errors: FormErrors;
};

/** Toggle kondisi mata + 3 angka (minus, silinder, plus), kelipatan 0,25. */
export default function EyeField({
    value,
    onChange,
    values,
    onValueChange,
    errors,
}: Props) {
    return (
        <fieldset className="grid gap-3 rounded-lg border p-4">
            <div className="grid gap-1">
                <legend id="has_eye_condition-label" className="font-medium">
                    Memakai kacamata/lensa kontak atau punya kelainan mata?
                </legend>
                <p className="text-xs text-muted-foreground">
                    Mata minus, silinder, atau plus.
                </p>
            </div>

            <Segmented
                name="has_eye_condition"
                value={value}
                options={YES_NO}
                onChange={onChange}
                error={errors.has_eye_condition}
                labelledBy="has_eye_condition-label"
            />
            <InputError
                id="has_eye_condition-error"
                message={errors.has_eye_condition}
            />

            {value === true && (
                <div className="grid gap-2">
                    <p className="text-sm text-muted-foreground">
                        Isi sesuai resep kacamata. Kosongkan yang tidak ada.
                        Contoh: 1,25 atau 2,5.
                    </p>
                    <div className="grid grid-cols-3 gap-3">
                        {EYE_INPUTS.map((input) => (
                            <div key={input.name} className="grid gap-2">
                                <Label htmlFor={input.name}>
                                    {input.label}
                                </Label>
                                <Input
                                    id={input.name}
                                    name={input.name}
                                    className="h-11"
                                    inputMode="decimal"
                                    autoComplete="off"
                                    placeholder="0"
                                    value={values[input.name]}
                                    onChange={(event) =>
                                        onValueChange(
                                            input.name,
                                            event.target.value.replace(
                                                /[^\d.,]/g,
                                                '',
                                            ),
                                        )
                                    }
                                    {...describedBy(
                                        input.name,
                                        errors[input.name],
                                    )}
                                />
                            </div>
                        ))}
                    </div>
                    {EYE_INPUTS.map((input) => (
                        <InputError
                            key={input.name}
                            id={`${input.name}-error`}
                            message={
                                errors[input.name] &&
                                `${input.label}: ${errors[input.name]}`
                            }
                        />
                    ))}
                </div>
            )}
        </fieldset>
    );
}
