import { Input } from '@/components/ui/input';
import { CONDITIONS } from '@/lib/application-form';
import EyeField from './eye-field';
import { describedBy, Field } from './fields';
import type { StepProps } from './step-props';
import YesNoField from './yes-no-field';

export default function StepPhysical({ data, setField, errors }: StepProps) {
    return (
        <div className="grid gap-6">
            <div className="grid grid-cols-2 gap-4">
                <Field
                    id="height_cm"
                    label="Tinggi badan (cm)"
                    error={errors.height_cm}
                >
                    <Input
                        id="height_cm"
                        name="height_cm"
                        className="h-11"
                        inputMode="numeric"
                        autoComplete="off"
                        placeholder="165"
                        maxLength={3}
                        value={data.height_cm}
                        onChange={(event) =>
                            setField(
                                'height_cm',
                                event.target.value.replace(/\D/g, ''),
                            )
                        }
                        {...describedBy('height_cm', errors.height_cm)}
                    />
                </Field>
                <Field
                    id="weight_kg"
                    label="Berat badan (kg)"
                    error={errors.weight_kg}
                >
                    <Input
                        id="weight_kg"
                        name="weight_kg"
                        className="h-11"
                        inputMode="decimal"
                        autoComplete="off"
                        placeholder="55"
                        maxLength={5}
                        value={data.weight_kg}
                        onChange={(event) =>
                            setField(
                                'weight_kg',
                                event.target.value.replace(/[^\d.,]/g, ''),
                            )
                        }
                        {...describedBy('weight_kg', errors.weight_kg)}
                    />
                </Field>
            </div>

            <p className="text-sm text-muted-foreground">
                Jawab dengan jujur sesuai kondisimu saat ini. Data kesehatan
                hanya dipakai untuk keperluan seleksi.
            </p>

            {CONDITIONS.slice(0, 4).map((condition) => (
                <YesNoField
                    key={condition.name}
                    name={condition.name}
                    question={condition.question}
                    hint={condition.hint}
                    value={data[condition.name]}
                    onChange={(value) => setField(condition.name, value)}
                    error={errors[condition.name]}
                    noteName={condition.note}
                    note={data[condition.note]}
                    onNoteChange={(value) => setField(condition.note, value)}
                    noteError={errors[condition.note]}
                    noteRequired={condition.noteRequired}
                    notePlaceholder={condition.placeholder}
                />
            ))}

            <EyeField
                value={data.has_eye_condition}
                onChange={(value) => setField('has_eye_condition', value)}
                values={{
                    eye_minus: data.eye_minus,
                    eye_cylinder: data.eye_cylinder,
                    eye_plus: data.eye_plus,
                }}
                onValueChange={(name, value) => setField(name, value)}
                errors={errors}
            />

            {CONDITIONS.slice(4).map((condition) => (
                <YesNoField
                    key={condition.name}
                    name={condition.name}
                    question={condition.question}
                    hint={condition.hint}
                    value={data[condition.name]}
                    onChange={(value) => setField(condition.name, value)}
                    error={errors[condition.name]}
                    noteName={condition.note}
                    note={data[condition.note]}
                    onNoteChange={(value) => setField(condition.note, value)}
                    noteError={errors[condition.note]}
                    noteRequired={condition.noteRequired}
                    notePlaceholder={condition.placeholder}
                />
            ))}
        </div>
    );
}
