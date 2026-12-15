import { Head, usePage } from '@inertiajs/react';
import { ClipboardList } from 'lucide-react';
import { form } from '@/routes';

// Placeholder — formulir pendaftaran 4 langkah dibangun di Fase 3
// (docs/teknis/modul/03-formulir.md).
export default function FormIndex() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Formulir Pendaftaran" />

            <div className="flex flex-1 flex-col items-center justify-center gap-4 p-6 text-center">
                <div className="flex size-14 items-center justify-center rounded-full bg-sun-100 text-navy-700 dark:bg-navy-800 dark:text-sun-400">
                    <ClipboardList className="size-7" />
                </div>
                <h1 className="text-xl font-bold">Halo, {auth.user.name}!</h1>
                <p className="max-w-md text-sm text-muted-foreground">
                    Akunmu sudah aktif. Formulir pendaftaran sedang disiapkan
                    dan akan tampil di halaman ini.
                </p>
            </div>
        </>
    );
}

FormIndex.layout = {
    breadcrumbs: [
        {
            title: 'Formulir Pendaftaran',
            href: form(),
        },
    ],
};
