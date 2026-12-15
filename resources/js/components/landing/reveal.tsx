import type { PropsWithChildren } from 'react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

type Props = PropsWithChildren<{ className?: string; delay?: number }>;

/**
 * Muncul perlahan saat masuk viewport. Animasi hanya berjalan jika pengguna
 * tidak memilih "kurangi gerakan" (motion-safe), selain itu konten langsung tampil.
 */
export default function Reveal({ children, className, delay = 0 }: Props) {
    const ref = useRef<HTMLDivElement>(null);
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const element = ref.current;

        if (!element) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry?.isIntersecting) {
                    setVisible(true);
                    observer.disconnect();
                }
            },
            { rootMargin: '0px 0px -8% 0px' },
        );

        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={ref}
            data-visible={visible}
            style={{ transitionDelay: `${delay}ms` }}
            className={cn(
                'motion-safe:transition-[opacity,translate] motion-safe:duration-500 motion-safe:ease-out motion-safe:data-[visible=false]:translate-y-6 motion-safe:data-[visible=false]:opacity-0',
                className,
            )}
        >
            {children}
        </div>
    );
}
