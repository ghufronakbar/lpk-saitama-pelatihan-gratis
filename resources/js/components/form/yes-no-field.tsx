import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { YesNo } from '@/types';
import { describedBy, Segmented, YES_NO } from './fields';

type Props = {
    name: string;
    question: string;
    hint?: string;
    value: YesNo;
    onChange: (value: boolean) => void;
    error?: string;
    noteName: string;
    note: string;
    onNoteChange: (value: string) => void;
    noteError?: string;
    /** Keterangan wajib jika "Ya" (luka/tato/tindik, skoliosis/kaki X-O). */
    noteRequired?: boolean;
    notePlaceholder?: string;
};

/** Pertanyaan Ya/Tidak + kolom keterangan yang muncul jika "Ya". */
export default function YesNoField({
    name,
    question,
    hint,
    value,
    onChange,
    error,
    noteName,
    note,
    onNoteChange,
    noteError,
    noteRequired = false,
    notePlaceholder,
}: Props) {
    return (
        <fieldset className="grid gap-3 rounded-lg border p-4">
            <div className="grid gap-1">
                <legend id={`${name}-label`} className="font-medium">
                    {question}
                </legend>
                {hint && (
                    <p className="text-xs text-muted-foreground">{hint}</p>
                )}
            </div>

            <Segmented
                name={name}
                value={value}
                options={YES_NO}
                onChange={onChange}
                error={error}
                labelledBy={`${name}-label`}
            />
            <InputError id={`${name}-error`} message={error} />

            {value === true && (
                <div className="grid gap-2">
                    <Label htmlFor={noteName}>
                        Keterangan
                        {!noteRequired && (
                            <span className="ml-1 font-normal text-muted-foreground">
                                (opsional)
                            </span>
                        )}
                    </Label>
                    <Input
                        id={noteName}
                        name={noteName}
                        className="h-11"
                        maxLength={255}
                        value={note}
                        placeholder={notePlaceholder}
                        onChange={(event) => onNoteChange(event.target.value)}
                        {...describedBy(noteName, noteError)}
                    />
                    <InputError id={`${noteName}-error`} message={noteError} />
                </div>
            )}
        </fieldset>
    );
}
