import { ChevronDown, RotateCcw, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { controlClassName, NativeSelect } from '@/components/form/fields';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import type {
    ApplicationFilterOptions,
    ApplicationFilterValues,
} from '@/types';

export const DEFAULT_FILTERS: ApplicationFilterValues = {
    q: '',
    status: 'terkirim',
    pendidikan: [],
    jk: '',
    dari: '',
    sampai: '',
    urut: 'terbaru',
    referral: '',
    seleksi: '',
};

const SORTS = [
    { value: 'terbaru', label: 'Terbaru dikirim' },
    { value: 'terlama', label: 'Terlama dikirim' },
    { value: 'nama', label: 'Nama (A–Z)' },
    { value: 'termuda', label: 'Usia termuda' },
    { value: 'tertua', label: 'Usia tertua' },
];

/** Query string tanpa nilai default, supaya URL tetap pendek dan bisa di-bookmark. */
export function filterQuery(
    values: ApplicationFilterValues,
): Record<string, string | string[]> {
    const query: Record<string, string | string[]> = {};

    for (const key of Object.keys(
        values,
    ) as (keyof ApplicationFilterValues)[]) {
        const value = values[key];
        const isDefault = Array.isArray(value)
            ? value.length === 0
            : value === DEFAULT_FILTERS[key];

        if (!isDefault) {
            query[key] = value;
        }
    }

    return query;
}

type Props = {
    values: ApplicationFilterValues;
    options: ApplicationFilterOptions;
    filtered: boolean;
    onChange: (next: Partial<ApplicationFilterValues>) => void;
};

/** Cari + filter di atas tabel pendaftar. Setiap perubahan langsung memuat ulang tabel. */
export default function ApplicationFilters({
    values,
    options,
    filtered,
    onChange,
}: Props) {
    const [search, setSearch] = useState(values.q);

    // Sinkron saat filter berubah dari luar (Reset, tombol kembali di browser).
    useEffect(() => setSearch(values.q), [values.q]);

    // Cari otomatis setelah berhenti mengetik.
    useEffect(() => {
        if (search.trim() === values.q) {
            return;
        }

        const timer = window.setTimeout(
            () => onChange({ q: search.trim() }),
            400,
        );

        return () => window.clearTimeout(timer);
    }, [search, values.q, onChange]);

    const toggleEducation = (value: string, checked: boolean) =>
        onChange({
            pendidikan: checked
                ? [...values.pendidikan, value]
                : values.pendidikan.filter((item) => item !== value),
        });

    const educationLabel =
        values.pendidikan.length === 0
            ? 'Semua pendidikan'
            : values.pendidikan.length === 1
              ? (options.education.find(
                    (option) => option.value === values.pendidikan[0],
                )?.label ?? '1 dipilih')
              : `${values.pendidikan.length} pendidikan`;

    const selectClass = 'h-9 w-full sm:w-auto text-sm md:text-sm';

    return (
        <div className="grid gap-3">
            <form
                role="search"
                className="relative"
                onSubmit={(event) => {
                    event.preventDefault();
                    onChange({ q: search.trim() });
                }}
            >
                <Search
                    aria-hidden
                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Cari nama, email, nomor WA, atau NIK"
                    aria-label="Cari pendaftar"
                    maxLength={100}
                    className={cn(controlClassName, 'h-10 pl-9')}
                />
            </form>

            <div className="flex flex-wrap items-end gap-2">
                <Labeled label="Status">
                    <NativeSelect
                        value={values.status}
                        onChange={(event) =>
                            onChange({ status: event.target.value })
                        }
                        className={selectClass}
                    >
                        {options.status.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Labeled>

                <Labeled label="Pendidikan">
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="outline"
                                className="h-9 w-full min-w-0 justify-between font-normal sm:w-44"
                            >
                                <span className="truncate">
                                    {educationLabel}
                                </span>
                                <ChevronDown className="text-muted-foreground" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" className="w-48">
                            {options.education.map((option) => (
                                <DropdownMenuCheckboxItem
                                    key={option.value}
                                    checked={values.pendidikan.includes(
                                        option.value,
                                    )}
                                    // Menu tetap terbuka supaya bisa memilih beberapa.
                                    onSelect={(event) => event.preventDefault()}
                                    onCheckedChange={(checked) =>
                                        toggleEducation(
                                            option.value,
                                            checked === true,
                                        )
                                    }
                                >
                                    {option.label}
                                </DropdownMenuCheckboxItem>
                            ))}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </Labeled>

                <Labeled label="Jenis kelamin">
                    <NativeSelect
                        value={values.jk}
                        onChange={(event) =>
                            onChange({ jk: event.target.value })
                        }
                        className={selectClass}
                    >
                        <option value="">Semua</option>
                        {options.gender.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Labeled>

                <Labeled label="Referral">
                    <NativeSelect
                        value={values.referral}
                        onChange={(event) =>
                            onChange({ referral: event.target.value })
                        }
                        className={cn(selectClass, 'sm:max-w-56')}
                    >
                        {options.referral.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Labeled>

                <Labeled label="Jadwal seleksi">
                    <NativeSelect
                        value={values.seleksi}
                        onChange={(event) =>
                            onChange({ seleksi: event.target.value })
                        }
                        className={cn(selectClass, 'sm:max-w-56')}
                    >
                        {options.selection.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Labeled>

                <Labeled label="Dikirim dari">
                    <input
                        type="date"
                        value={values.dari}
                        max={values.sampai || undefined}
                        onChange={(event) =>
                            onChange({ dari: event.target.value })
                        }
                        className={cn(controlClassName, 'h-9 text-sm sm:w-40')}
                    />
                </Labeled>

                <Labeled label="sampai">
                    <input
                        type="date"
                        value={values.sampai}
                        min={values.dari || undefined}
                        onChange={(event) =>
                            onChange({ sampai: event.target.value })
                        }
                        className={cn(controlClassName, 'h-9 text-sm sm:w-40')}
                    />
                </Labeled>

                <Labeled label="Urutkan">
                    <NativeSelect
                        value={values.urut}
                        onChange={(event) =>
                            onChange({ urut: event.target.value })
                        }
                        className={selectClass}
                    >
                        {SORTS.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Labeled>

                {filtered && (
                    <Button
                        variant="ghost"
                        className="h-9"
                        onClick={() => onChange({ ...DEFAULT_FILTERS })}
                    >
                        <RotateCcw />
                        Reset
                    </Button>
                )}
            </div>
        </div>
    );
}

function Labeled({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <label className="grid w-[calc(50%-0.25rem)] gap-1 text-xs text-muted-foreground sm:w-auto">
            {label}
            {children}
        </label>
    );
}
