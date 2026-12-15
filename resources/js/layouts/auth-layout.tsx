import { useEffect } from 'react';
import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    // Setelah login/daftar pengguna masuk ke /form atau /dashboard:
    // unduh layout-nya lebih dulu saat browser senggang.
    useEffect(() => {
        const id = window.setTimeout(() => {
            void import('@/layouts/app-layout');
        }, 1500);

        return () => window.clearTimeout(id);
    }, []);

    return (
        <AuthLayoutTemplate title={title} description={description}>
            {children}
        </AuthLayoutTemplate>
    );
}
