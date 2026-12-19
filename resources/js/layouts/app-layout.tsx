import AnnouncementPopup from '@/components/announcement/announcement-popup';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types';

export default function AppLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    return (
        <TooltipProvider delayDuration={0}>
            <AppLayoutTemplate breadcrumbs={breadcrumbs}>
                {children}
            </AppLayoutTemplate>
            {/* Toast dari flash Inertia (mis. "Profil berhasil diperbarui.") */}
            <Toaster />
            {/* Popup pengumuman untuk peserta (K-52); kosong untuk admin. */}
            <AnnouncementPopup />
        </TooltipProvider>
    );
}
