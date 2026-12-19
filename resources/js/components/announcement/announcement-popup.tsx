import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AnnouncementView from '@/components/announcement/announcement-view';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { xsrfToken } from '@/lib/http';
import { form } from '@/routes';
import { dismiss } from '@/routes/announcement';

/**
 * Popup yang sudah ditutup di tab ini. Disimpan juga di luar React supaya
 * tetap tertutup jika komponen dipasang ulang dengan props lama dari
 * riwayat (tombol Back).
 */
const closedKeys = new Set<string>();

/** Catat di server bahwa revisi ini sudah ditutup (berlaku sampai logout). */
function sendDismiss(revision: number) {
    void fetch(dismiss.url(), {
        method: 'POST',
        keepalive: true,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify({ revision }),
    }).catch(() => {
        // Gagal terkirim: popup muncul lagi di halaman berikutnya. Tidak apa-apa.
    });
}

/**
 * Popup pengumuman untuk peserta (K-52). Isinya dari props bersama
 * `announcementPopup`, yang hanya terisi selama peserta belum menutupnya.
 */
export default function AnnouncementPopup() {
    const { props, url } = usePage();
    const announcement = props.announcementPopup;
    const [closedKey, setClosedKey] = useState<string | null>(null);

    if (!announcement) {
        return null;
    }

    const { key, revision } = announcement;
    const open = closedKey !== key && !closedKeys.has(key);

    const close = () => {
        if (closedKey === key) {
            return;
        }

        closedKeys.add(key);
        setClosedKey(key);
        sendDismiss(revision);
    };

    const continueForm = () => {
        close();

        if (!url.startsWith(form.url())) {
            router.visit(form());
        }
    };

    return (
        <Dialog open={open} onOpenChange={(next) => !next && close()}>
            <DialogContent
                className="max-h-[92dvh] gap-0 overflow-y-auto p-0 sm:max-w-md [&>button:last-child]:rounded-full [&>button:last-child]:bg-white/90 [&>button:last-child]:p-1 [&>button:last-child]:text-navy-900 [&>button:last-child]:opacity-100"
                // Tanpa teks tidak ada DialogDescription; beri tahu Radix bahwa itu disengaja.
                {...(announcement.body
                    ? {}
                    : { 'aria-describedby': undefined })}
            >
                <AnnouncementView
                    content={announcement}
                    progress={announcement.progress}
                    Title={DialogTitle}
                    Description={DialogDescription}
                    onContinue={continueForm}
                    onCta={close}
                    onClose={close}
                />
            </DialogContent>
        </Dialog>
    );
}
