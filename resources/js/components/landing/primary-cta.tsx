import { Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import { dashboard, form, register } from '@/routes';

/**
 * Tujuan CTA utama mengikuti status login (docs/teknis/modul/01-landing.md):
 * tamu → daftar, peserta → lanjutkan formulir, admin → dashboard.
 */
export function useCtaTarget() {
    const { auth } = usePage().props;

    if (!auth.user) {
        return { href: register(), label: 'Daftar Gratis Sekarang' };
    }

    if (auth.user.role === 'admin') {
        return { href: dashboard(), label: 'Buka Dashboard' };
    }

    return { href: form(), label: 'Lanjutkan Pendaftaran' };
}

const tones = {
    sun: 'border-navy-800 bg-sun-400 text-navy-900 shadow-[0_4px_0_var(--color-navy-800)] hover:bg-sun-300',
    navy: 'border-navy-950 bg-navy-700 text-white shadow-[0_4px_0_var(--color-navy-950)] hover:bg-navy-600',
};

const sizes = {
    sm: 'h-10 px-4 text-sm',
    md: 'h-12 px-6 text-base',
    lg: 'h-14 px-7 text-base sm:text-lg',
};

type Props = {
    tone?: keyof typeof tones;
    size?: keyof typeof sizes;
    label?: string;
    className?: string;
};

export function ctaClassName({
    tone = 'sun',
    size = 'md',
    className,
}: Omit<Props, 'label'> = {}) {
    return cn(
        'group inline-flex items-center justify-center gap-2 rounded-xl border-2 font-bold whitespace-nowrap transition-[transform,box-shadow,background-color] outline-none focus-visible:ring-[3px] focus-visible:ring-navy-400/70 active:translate-y-1 active:shadow-none',
        tones[tone],
        sizes[size],
        className,
    );
}

export default function PrimaryCta({ label, ...props }: Props) {
    const target = useCtaTarget();

    return (
        <Link href={target.href} className={ctaClassName(props)}>
            {label ?? target.label}
            <ArrowRight className="size-5 transition-transform group-hover:translate-x-0.5" />
        </Link>
    );
}
