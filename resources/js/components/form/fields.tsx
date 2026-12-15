import type { ComponentProps, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/** Kelas dasar yang sama dengan <Input> shadcn, dipakai textarea & select native. */
export const controlClassName =
    'w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

type FieldProps = {
    id: string;
    label: ReactNode;
    error?: string;
    hint?: ReactNode;
    optional?: boolean;
    /** Untuk grup pilihan (radiogroup): label dirujuk lewat aria-labelledby. */
    group?: boolean;
    className?: string;
    children: ReactNode;
};

/** Label + kontrol + petunjuk + pesan error. */
export function Field({
    id,
    label,
    error,
    hint,
    optional,
    group,
    className,
    children,
}: FieldProps) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={group ? undefined : id} id={`${id}-label`}>
                {label}
                {optional && (
                    <span className="ml-1 font-normal text-muted-foreground">
                        (opsional)
                    </span>
                )}
            </Label>
            {children}
            {hint && !error && (
                <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

/** Atribut aksesibilitas untuk kontrol yang punya error/petunjuk. */
export function describedBy(id: string, error?: string, hint?: boolean) {
    return {
        'aria-invalid': error ? true : undefined,
        'aria-describedby': error
            ? `${id}-error`
            : hint
              ? `${id}-hint`
              : undefined,
    } as const;
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            rows={3}
            className={cn(controlClassName, 'min-h-20 py-2', className)}
            {...props}
        />
    );
}

/** Select native: di HP memakai pemilih bawaan sistem yang lebih mudah. */
export function NativeSelect({
    className,
    children,
    ...props
}: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                controlClassName,
                'h-11 appearance-none bg-[url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%2364748b%22%20stroke-width%3D%222%22%3E%3Cpath%20d%3D%22m6%209%206%206%206-6%22%2F%3E%3C%2Fsvg%3E")] bg-[length:1rem] bg-[position:right_0.75rem_center] bg-no-repeat pr-9 dark:bg-navy-950',
                className,
            )}
            {...props}
        >
            {children}
        </select>
    );
}

type Choice<T> = { value: T; label: string };

type SegmentedProps<T> = {
    name: string;
    value: T | null;
    options: Choice<T>[];
    onChange: (value: T) => void;
    error?: string;
    labelledBy: string;
};

/**
 * Pilihan tunggal berbentuk tombol besar (radio group). Dipakai untuk Ya/Tidak
 * dan jenis kelamin, supaya "Tidak" tercatat eksplisit, beda dari "belum diisi".
 */
export function Segmented<T extends string | boolean>({
    name,
    value,
    options,
    onChange,
    error,
    labelledBy,
}: SegmentedProps<T>) {
    return (
        <div
            role="radiogroup"
            aria-labelledby={labelledBy}
            aria-invalid={error ? true : undefined}
            aria-describedby={error ? `${name}-error` : undefined}
            className="grid grid-cols-2 gap-2"
        >
            {options.map((option) => {
                const checked = value === option.value;

                return (
                    <label
                        key={String(option.value)}
                        className={cn(
                            'flex h-11 cursor-pointer items-center justify-center rounded-md border text-sm font-semibold transition-colors select-none has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50',
                            checked
                                ? 'border-navy-700 bg-navy-700 text-white dark:border-sun-400 dark:bg-sun-400 dark:text-navy-950'
                                : 'border-input bg-background hover:bg-accent',
                            error && !checked && 'border-destructive',
                        )}
                    >
                        <input
                            type="radio"
                            name={name}
                            className="sr-only"
                            checked={checked}
                            onChange={() => onChange(option.value)}
                        />
                        {option.label}
                    </label>
                );
            })}
        </div>
    );
}

export const YES_NO: Choice<boolean>[] = [
    { value: true, label: 'Ya' },
    { value: false, label: 'Tidak' },
];
