import { createInertiaApp } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import { initializeTheme } from '@/hooks/use-appearance';
import AuthLayout from '@/layouts/auth-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Pelatihan Gratis LPK Saitama';

// Layout area login (sidebar, dropdown, tooltip, toast) dimuat terpisah supaya
// landing page tidak ikut mengunduhnya. Chunk-nya di-preload oleh app.blade.php.
const AppLayout = lazy(() => import('@/layouts/app-layout'));
const SettingsLayout = lazy(() => import('@/layouts/settings/layout'));

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            // Halaman publik merender PublicLayout sendiri (butuh props `contact`).
            case name.startsWith('landing/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return <Suspense fallback={null}>{app}</Suspense>;
    },
    progress: {
        color: '#FAEF1B',
    },
});

// This will set light / dark mode on load...
initializeTheme();
