import { Check, ChevronsUpDown, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Spinner } from '@/components/ui/spinner';
import { useRegions } from '@/lib/regions';
import { cn } from '@/lib/utils';
import { controlClassName } from './fields';

type Props = {
    id: string;
    /** Kode terpilih ('' = belum memilih). */
    value: string;
    /** Kode wilayah induk; null untuk provinsi. */
    parent: string | null;
    /** False jika wilayah induk belum dipilih. */
    enabled: boolean;
    /** Nama wilayah terpilih dari server (tampil sebelum daftar selesai dimuat). */
    selectedName?: string;
    placeholder: string;
    disabledPlaceholder: string;
    searchPlaceholder: string;
    onSelect: (code: string, name: string) => void;
    invalid?: boolean;
    describedBy?: string;
};

/** Di layar sentuh, keyboard tidak langsung muncul menutupi daftar. */
const prefersTouch = () =>
    typeof window !== 'undefined' &&
    window.matchMedia('(pointer: coarse)').matches;

/**
 * Dropdown wilayah dengan kolom cari (K-29). Satu kecamatan bisa punya
 * puluhan desa, jadi peserta cukup mengetik sebagian nama.
 */
export default function RegionCombobox({
    id,
    value,
    parent,
    enabled,
    selectedName,
    placeholder,
    disabledPlaceholder,
    searchPlaceholder,
    onSelect,
    invalid,
    describedBy,
}: Props) {
    const [open, setOpen] = useState(false);
    const { status, options, retry } = useRegions(parent, enabled);
    const name =
        value === ''
            ? undefined
            : (selectedName ??
              options.find((option) => option.code === value)?.name);
    const listId = `${id}-list`;

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <button
                    type="button"
                    id={id}
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={listId}
                    aria-invalid={invalid ? true : undefined}
                    aria-describedby={describedBy}
                    disabled={!enabled}
                    className={cn(
                        controlClassName,
                        'flex h-11 items-center justify-between gap-2 text-left dark:bg-navy-950',
                        !name && 'text-muted-foreground',
                    )}
                >
                    <span className="truncate">
                        {enabled
                            ? (name ??
                              (value !== '' && status === 'loading'
                                  ? 'Memuat…'
                                  : placeholder))
                            : disabledPlaceholder}
                    </span>
                    <ChevronsUpDown className="size-4 shrink-0 opacity-50" />
                </button>
            </PopoverTrigger>
            <PopoverContent
                align="start"
                className="w-(--radix-popover-trigger-width) min-w-64 p-0"
                onOpenAutoFocus={(event) => {
                    if (prefersTouch()) {
                        event.preventDefault();
                    }
                }}
            >
                {/* Sorotan awal di pilihan saat ini, bukan di baris pertama. */}
                <Command defaultValue={value || undefined}>
                    <CommandInput placeholder={searchPlaceholder} />
                    <CommandList id={listId}>
                        {status === 'loading' && (
                            <div
                                role="status"
                                className="flex items-center justify-center gap-2 py-6 text-sm text-muted-foreground"
                            >
                                <Spinner />
                                Memuat daftar…
                            </div>
                        )}
                        {status === 'error' && (
                            <div className="grid justify-items-center gap-2 px-4 py-6 text-center text-sm">
                                <p>Daftar gagal dimuat. Periksa koneksimu.</p>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={retry}
                                >
                                    <RefreshCw />
                                    Coba lagi
                                </Button>
                            </div>
                        )}
                        {status === 'ready' && (
                            <>
                                <CommandEmpty>Tidak ditemukan.</CommandEmpty>
                                <CommandGroup>
                                    {options.map((option) => (
                                        <CommandItem
                                            key={option.code}
                                            value={option.code}
                                            keywords={[option.name]}
                                            className="py-2.5"
                                            onSelect={() => {
                                                onSelect(
                                                    option.code,
                                                    option.name,
                                                );
                                                setOpen(false);
                                            }}
                                        >
                                            <Check
                                                className={cn(
                                                    value === option.code
                                                        ? 'opacity-100'
                                                        : 'opacity-0',
                                                )}
                                            />
                                            {option.name}
                                        </CommandItem>
                                    ))}
                                </CommandGroup>
                            </>
                        )}
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
