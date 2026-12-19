import { cn } from '@/lib/utils';

type Props = {
    /** Urutan kebalikan (kuning, merah, navy), seperti pita bawah poster. */
    reverse?: boolean;
    className?: string;
};

/**
 * Pita tiga warna dari poster resmi: navy, merah, kuning. Navy paling
 * lebar dan merah paling sempit, supaya merah tetap aksen kecil.
 */
export default function BrandStripe({ reverse = false, className }: Props) {
    return (
        <div
            aria-hidden
            className={cn(
                'flex h-1.5 w-full sm:h-2',
                reverse && 'flex-row-reverse',
                className,
            )}
        >
            <span className="flex-[6] bg-navy-700 dark:bg-navy-500" />
            <span className="flex-1 bg-momiji-400" />
            <span className="flex-[3] bg-sun-400" />
        </div>
    );
}
