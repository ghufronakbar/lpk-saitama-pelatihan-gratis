import { Moon, Sun } from 'lucide-react';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

/**
 * Tombol ganti tema di header semua halaman (publik, login/daftar, form, dashboard).
 * Sengaja tanpa dropdown supaya landing page tidak ikut mengunduh Radix menu.
 */
export default function ThemeToggle({ className }: { className?: string }) {
    const { resolvedAppearance, toggleAppearance } = useAppearance();
    const label =
        resolvedAppearance === 'dark'
            ? 'Ganti ke tema terang'
            : 'Ganti ke tema gelap';

    return (
        <button
            type="button"
            onClick={toggleAppearance}
            aria-label={label}
            title={label}
            className={cn(
                'grid size-10 shrink-0 place-items-center rounded-lg text-navy-800 transition outline-none hover:bg-navy-50 focus-visible:ring-[3px] focus-visible:ring-navy-400/60 dark:text-navy-100 dark:hover:bg-navy-900',
                className,
            )}
        >
            <Moon className="size-5 dark:hidden" aria-hidden="true" />
            <Sun className="hidden size-5 dark:block" aria-hidden="true" />
        </button>
    );
}
