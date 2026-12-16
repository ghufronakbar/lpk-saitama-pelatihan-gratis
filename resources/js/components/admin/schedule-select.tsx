import { describedBy, Field, NativeSelect } from '@/components/form/fields';
import type { SelectionSchedule } from '@/types';

type Props = {
    id: string;
    schedules: SelectionSchedule[];
    value: string;
    error?: string;
    onChange: (value: string) => void;
};

/** Dropdown jadwal seleksi, isinya langsung "Magelang, 25 Desember 2026". */
export default function ScheduleSelect({
    id,
    schedules,
    value,
    error,
    onChange,
}: Props) {
    const description = schedules.find(
        (schedule) => String(schedule.id) === value,
    )?.description;

    return (
        <Field
            id={id}
            label="Jadwal seleksi"
            error={error}
            hint={
                description ? (
                    <span className="break-words whitespace-pre-line">
                        {description}
                    </span>
                ) : undefined
            }
        >
            <NativeSelect
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="h-10"
                {...describedBy(id, error, Boolean(description))}
            >
                <option value="" disabled>
                    Pilih tempat dan tanggal
                </option>
                {schedules.map((schedule) => (
                    <option key={schedule.id} value={schedule.id}>
                        {schedule.label}
                        {schedule.is_past ? ' · sudah lewat' : ''}
                    </option>
                ))}
            </NativeSelect>
        </Field>
    );
}
