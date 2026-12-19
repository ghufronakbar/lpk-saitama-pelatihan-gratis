import { Link, usePage } from '@inertiajs/react';
import { MapPin, Menu, MessageCircle } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import BrandStripe from '@/components/landing/brand-stripe';
import PrimaryCta, { ctaClassName } from '@/components/landing/primary-cta';
import WhatsAppFab from '@/components/landing/whatsapp-fab';
import ThemeToggle from '@/components/theme-toggle';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { navSections, whatsAppGreeting } from '@/content/landing';
import { formatPhone, whatsAppUrl } from '@/lib/phone';
import { home, login, privacy } from '@/routes';
import type { Contact } from '@/types';
import ptSaitamaLogo from '../../images/brand/pt-saitama-putih.webp';

type Props = PropsWithChildren<{ contact: Contact }>;

/** Layout halaman publik: landing page dan kebijakan privasi. */
export default function PublicLayout({ children, contact }: Props) {
    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <a
                href="#konten"
                className="sr-only z-50 rounded-md bg-sun-400 px-4 py-2 font-semibold text-navy-900 focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Lewati ke konten
            </a>
            <SiteHeader />
            <main id="konten" className="flex-1">
                {children}
            </main>
            <SiteFooter contact={contact} />
            <WhatsAppFab phone={contact.whatsapp} />
        </div>
    );
}

function Brand() {
    return (
        <Link
            href={home()}
            className="flex items-center gap-2.5 rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-navy-400/60"
        >
            <AppLogoIcon className="size-10 shrink-0" alt="" />
            <span className="leading-tight">
                <span className="block font-extrabold text-navy-800 dark:text-white">
                    LPK Saitama
                </span>
                <span className="block text-xs font-medium text-muted-foreground">
                    Pelatihan Bahasa Jepang Gratis
                </span>
            </span>
        </Link>
    );
}

function SiteHeader() {
    const { auth } = usePage().props;

    return (
        <header className="sticky top-0 z-40 border-b border-border/70 bg-background/90 backdrop-blur supports-[backdrop-filter]:bg-background/75">
            <BrandStripe />
            <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-10">
                <Brand />

                <nav aria-label="Navigasi utama" className="hidden lg:block">
                    <ul className="flex items-center gap-1">
                        {navSections.map((section) => (
                            <li key={section.id}>
                                <a
                                    href={`/#${section.id}`}
                                    className="rounded-md px-3 py-2 text-sm font-semibold text-navy-800 transition hover:bg-navy-50 dark:text-navy-100 dark:hover:bg-navy-900"
                                >
                                    {section.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="flex items-center gap-2">
                    <ThemeToggle />
                    {auth.user ? (
                        <PrimaryCta
                            size="sm"
                            className="hidden sm:inline-flex"
                        />
                    ) : (
                        <>
                            <Link
                                href={login()}
                                className="hidden rounded-md px-3 py-2 text-sm font-semibold text-navy-800 hover:bg-navy-50 sm:block dark:text-navy-100 dark:hover:bg-navy-900"
                            >
                                Masuk
                            </Link>
                            <PrimaryCta
                                size="sm"
                                label="Daftar"
                                className="hidden sm:inline-flex"
                            />
                        </>
                    )}
                    <MobileMenu />
                </div>
            </div>
        </header>
    );
}

function MobileMenu() {
    const { auth } = usePage().props;

    return (
        <Sheet>
            <SheetTrigger
                className="grid size-10 place-items-center rounded-lg text-navy-800 hover:bg-navy-50 lg:hidden dark:text-navy-100 dark:hover:bg-navy-900"
                aria-label="Buka menu"
            >
                <Menu className="size-6" />
            </SheetTrigger>
            <SheetContent side="right" className="w-72 gap-0 p-0">
                <div className="border-b p-4">
                    <SheetTitle className="sr-only">Menu</SheetTitle>
                    <Brand />
                </div>
                <nav aria-label="Navigasi utama (seluler)" className="p-2">
                    <ul>
                        {navSections.map((section) => (
                            <li key={section.id}>
                                <SheetClose asChild>
                                    <a
                                        href={`/#${section.id}`}
                                        className="block rounded-md px-3 py-3 font-semibold text-navy-800 hover:bg-navy-50 dark:text-navy-100 dark:hover:bg-navy-900"
                                    >
                                        {section.label}
                                    </a>
                                </SheetClose>
                            </li>
                        ))}
                    </ul>
                </nav>
                <div className="mt-auto flex flex-col gap-3 border-t p-4">
                    <PrimaryCta size="md" className="w-full" />
                    {!auth.user && (
                        <Link
                            href={login()}
                            className={ctaClassName({
                                tone: 'navy',
                                size: 'md',
                                className: 'w-full',
                            })}
                        >
                            Masuk
                        </Link>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    );
}

function SiteFooter({ contact }: { contact: Contact }) {
    const year = new Date().getFullYear();
    const linkClass =
        'rounded-sm text-navy-100 underline-offset-4 hover:text-white hover:underline';

    return (
        <footer className="bg-navy-900 text-navy-100 dark:bg-black/40">
            <BrandStripe reverse />
            <div className="mx-auto grid max-w-6xl gap-10 px-6 py-14 sm:px-10 md:grid-cols-[1.5fr_1fr_1fr]">
                <div>
                    <div className="flex items-center gap-4">
                        <AppLogoIcon
                            className="size-14 rounded-lg bg-white p-1"
                            alt="Logo LPK Saitama"
                        />
                        <img
                            src={ptSaitamaLogo}
                            alt="PT Saitama Juara Mendunia"
                            width={1280}
                            height={350}
                            loading="lazy"
                            className="h-12 w-auto"
                        />
                    </div>
                    <p className="mt-5 max-w-sm text-sm leading-relaxed text-navy-200">
                        LPK Saitama Magelang, lembaga pelatihan kerja dan mitra
                        IM Japan. Bagian dari PT Saitama Juara Mendunia.
                    </p>
                    <p className="mt-4 flex max-w-sm gap-2 text-sm text-navy-200">
                        <MapPin className="mt-0.5 size-4 shrink-0 text-sun-400" />
                        {contact.address}
                    </p>
                </div>

                <div>
                    <h2 className="text-sm font-bold tracking-wider text-white uppercase">
                        Program
                    </h2>
                    <ul className="mt-4 space-y-2.5 text-sm">
                        {navSections.map((section) => (
                            <li key={section.id}>
                                <a
                                    href={`/#${section.id}`}
                                    className={linkClass}
                                >
                                    {section.longLabel}
                                </a>
                            </li>
                        ))}
                        <li>
                            <Link href={privacy()} className={linkClass}>
                                Kebijakan privasi
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 className="text-sm font-bold tracking-wider text-white uppercase">
                        Kontak
                    </h2>
                    <ul className="mt-4 space-y-2.5 text-sm">
                        <li>
                            <a
                                href={whatsAppUrl(
                                    contact.whatsapp,
                                    whatsAppGreeting,
                                )}
                                target="_blank"
                                rel="noopener noreferrer"
                                className={`${linkClass} inline-flex items-center gap-2`}
                            >
                                <MessageCircle className="size-4 text-sun-400" />
                                WhatsApp {formatPhone(contact.whatsapp)}
                            </a>
                        </li>
                        <li>
                            <a
                                href={contact.links.company}
                                target="_blank"
                                rel="noopener"
                                className={linkClass}
                            >
                                ptsaitama.com
                            </a>
                        </li>
                        <li>
                            <a
                                href={contact.links.lpk}
                                target="_blank"
                                rel="noopener"
                                className={linkClass}
                            >
                                lpksaitama.com
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div className="border-t border-white/10">
                <p className="mx-auto max-w-6xl px-6 py-5 text-xs text-navy-300 sm:px-10">
                    © {year} PT Saitama Juara Mendunia. Semua hak dilindungi.
                </p>
            </div>
        </footer>
    );
}
