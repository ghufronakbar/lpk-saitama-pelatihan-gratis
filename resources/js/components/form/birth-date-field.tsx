import { useState } from 'react';
import { ageFrom, MONTHS } from '@/lib/date';
import { NativeSelect } from './fields';

type Props = {
    id: string;
    value: string;
    onChange: (value: string) => void;
    invalid?: boolean;
    describedBy?: string;
};

type Parts = { day: string; month: string; year: string };

function split(value: string): Parts {
    const [year = '', month = '', day = ''] = value.split('-');

    return { day, month, year };
}

const pad = (value: number) => String(value).padStart(2, '0');

/**
 * Tanggal lahir dengan 3 pilihan (tanggal, bulan, tahun). Lebih mudah di HP
 * daripada kalender, yang harus digulir mundur puluhan tahun.
 */
export default function BirthDateField({
    id,
    value,
    onChange,
    invalid,
    describedBy,
}: Props) {
    const [parts, setParts] = useState<Parts>(() => split(value));
    const [lastValue, setLastValue] = useState(value);

    // Nilai dari server berubah (mis. sinkron dari perangkat lain).
    if (value !== lastValue) {
        setLastValue(value);

        if (value !== '') {
            setParts(split(value));
        }
    }

    const thisYear = new Date().getFullYear();
    const years = Array.from(
        { length: 60 },
        (_, index) => thisYear - 14 - index,
    );
    const days = Array.from({ length: 31 }, (_, index) => index + 1);

    const update = (next: Partial<Parts>) => {
        const merged = { ...parts, ...next };
        setParts(merged);

        const { day, month, year } = merged;

        if (day && month && year) {
            // Tanggal mustahil (31 Februari) dikirim apa adanya; server menolaknya.
            onChange(`${year}-${month}-${day}`);
        } else if (value !== '') {
            onChange('');
        }
    };

    const age = ageFrom(value);
    const common = {
        'aria-invalid': invalid || undefined,
        'aria-describedby': describedBy,
    };

    return (
        <div className="grid gap-2">
            <div className="grid grid-cols-[5rem_1fr_6rem] gap-2">
                <NativeSelect
                    id={id}
                    aria-label="Tanggal"
                    value={parts.day}
                    onChange={(event) => update({ day: event.target.value })}
                    {...common}
                >
                    <option value="">Tgl</option>
                    {days.map((day) => (
                        <option key={day} value={pad(day)}>
                            {day}
                        </option>
                    ))}
                </NativeSelect>
                <NativeSelect
                    aria-label="Bulan"
                    value={parts.month}
                    onChange={(event) => update({ month: event.target.value })}
                    {...common}
                >
                    <option value="">Bulan</option>
                    {MONTHS.map((month, index) => (
                        <option key={month} value={pad(index + 1)}>
                            {month}
                        </option>
                    ))}
                </NativeSelect>
                <NativeSelect
                    aria-label="Tahun"
                    value={parts.year}
                    onChange={(event) => update({ year: event.target.value })}
                    {...common}
                >
                    <option value="">Tahun</option>
                    {years.map((year) => (
                        <option key={year} value={String(year)}>
                            {year}
                        </option>
                    ))}
                </NativeSelect>
            </div>
            {age !== null && age >= 0 && (
                <p className="text-xs text-muted-foreground">
                    Usia saat ini: {age} tahun
                </p>
            )}
        </div>
    );
}
