import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

const number = new Intl.NumberFormat('id-ID');

/** Navigasi halaman dari paginator Laravel (`links` sudah membawa query filter). */
export default function Pagination<T>({
    page,
    noun,
}: {
    page: Paginated<T>;
    noun: string;
}) {
    if (page.total === 0) {
        return null;
    }

    const pages = page.links.slice(1, -1);

    return (
        <nav
            aria-label="Halaman"
            className="flex flex-wrap items-center justify-between gap-3 text-sm"
        >
            <p className="text-muted-foreground">
                Menampilkan {number.format(page.from ?? 0)}–
                {number.format(page.to ?? 0)} dari {number.format(page.total)}{' '}
                {noun}
            </p>

            {page.last_page > 1 && (
                <ul className="flex items-center gap-1">
                    <li>
                        <PageLink
                            href={page.prev_page_url}
                            label="Halaman sebelumnya"
                        >
                            <ChevronLeft className="size-4" />
                        </PageLink>
                    </li>
                    {pages.map((link, index) => (
                        <li
                            key={`${link.label}-${index}`}
                            className={cn(
                                // Di layar kecil cukup halaman aktif + panah.
                                !link.active && 'hidden sm:block',
                            )}
                        >
                            {link.url === null ? (
                                <span className="px-2 text-muted-foreground">
                                    …
                                </span>
                            ) : (
                                <PageLink
                                    href={link.url}
                                    label={`Halaman ${link.label}`}
                                    active={link.active}
                                >
                                    {link.label}
                                </PageLink>
                            )}
                        </li>
                    ))}
                    <li>
                        <PageLink
                            href={page.next_page_url}
                            label="Halaman berikutnya"
                        >
                            <ChevronRight className="size-4" />
                        </PageLink>
                    </li>
                </ul>
            )}
        </nav>
    );
}

function PageLink({
    href,
    label,
    active,
    children,
}: {
    href: string | null;
    label: string;
    active?: boolean;
    children: React.ReactNode;
}) {
    const className = cn(
        'flex h-9 min-w-9 items-center justify-center rounded-md border px-2 tabular-nums',
        active
            ? 'border-primary bg-primary text-primary-foreground'
            : 'bg-background hover:bg-muted',
    );

    if (href === null) {
        return (
            <span
                aria-hidden
                className={cn(className, 'pointer-events-none opacity-40')}
            >
                {children}
            </span>
        );
    }

    return (
        <Link
            href={href}
            aria-label={label}
            aria-current={active ? 'page' : undefined}
            className={className}
        >
            {children}
        </Link>
    );
}
