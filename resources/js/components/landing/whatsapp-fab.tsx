import { MessageCircle } from 'lucide-react';
import { whatsAppGreeting } from '@/content/landing';
import { whatsAppUrl } from '@/lib/phone';

/** Tombol WhatsApp melayang di semua halaman publik. */
export default function WhatsAppFab({ phone }: { phone: string }) {
    return (
        <a
            href={whatsAppUrl(phone, whatsAppGreeting)}
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Tanya admin lewat WhatsApp"
            className="fixed right-4 bottom-4 z-40 inline-flex h-14 items-center gap-2 rounded-full bg-green-700 px-4 font-semibold text-white shadow-lg ring-4 ring-white/80 transition hover:bg-green-800 focus-visible:ring-green-300 focus-visible:outline-none sm:right-6 sm:bottom-6 dark:ring-navy-950/80"
        >
            <MessageCircle className="size-6" />
            <span className="hidden sm:inline">Tanya Admin</span>
        </a>
    );
}
