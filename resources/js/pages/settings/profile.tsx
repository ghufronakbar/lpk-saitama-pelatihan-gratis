import { Form, Head, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { whatsAppUrl } from '@/lib/phone';
import { edit } from '@/routes/profile';

type Props = {
    canEditProfile: boolean;
    contactWhatsApp: string;
};

export default function Profile({ canEditProfile, contactWhatsApp }: Props) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Profil" />

            <h1 className="sr-only">Profil</h1>

            {canEditProfile ? (
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Profil"
                        description="Ubah nama dan email akun admin"
                    />

                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nama</Label>

                                    <Input
                                        id="name"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.name}
                                        name="name"
                                        required
                                        autoComplete="name"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>

                                    <Input
                                        id="email"
                                        type="email"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.email}
                                        name="email"
                                        required
                                        autoComplete="username"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.email}
                                    />
                                </div>

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        Simpan
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </div>
            ) : (
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Data akun"
                        description="Data ini ikut terkirim di formulir pendaftaran, jadi tidak bisa diubah sendiri."
                    />

                    <dl className="divide-y rounded-lg border">
                        {[
                            ['Nama lengkap', auth.user.name],
                            ['Email', auth.user.email],
                            ['Nomor WhatsApp', auth.user.phone ?? '-'],
                        ].map(([label, value]) => (
                            <div
                                key={label}
                                className="grid gap-1 px-4 py-3 sm:grid-cols-3"
                            >
                                <dt className="text-sm text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="text-sm font-medium break-all sm:col-span-2">
                                    {value}
                                </dd>
                            </div>
                        ))}
                    </dl>

                    <p className="text-sm text-muted-foreground">
                        Ada yang salah?{' '}
                        <a
                            href={whatsAppUrl(
                                contactWhatsApp,
                                `Halo admin, saya ingin memperbaiki data akun pendaftaran (email: ${auth.user.email}).`,
                            )}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            Hubungi admin via WhatsApp
                        </a>
                    </p>
                </div>
            )}
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profil',
            href: edit(),
        },
    ],
};
