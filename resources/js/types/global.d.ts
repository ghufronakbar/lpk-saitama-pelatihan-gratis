import type { ParticipantAnnouncement } from '@/types/announcement';
import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            lpk: { name: string; whatsapp: string };
            /** Popup pengumuman; hanya terisi untuk peserta yang belum menutupnya. */
            announcementPopup: ParticipantAnnouncement | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
