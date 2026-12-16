import { Form, Head, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { whatsAppUrl } from '@/lib/phone';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    const { lpk } = usePage().props;

    return (
        <>
            <Head title="Lupa kata sandi" />

            {status && (
                <div className="rounded-md bg-green-50 p-3 text-center text-sm font-medium text-green-700 dark:bg-green-950 dark:text-green-300">
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <Form {...email.form()}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email akun</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoComplete="email"
                                    autoCapitalize="none"
                                    autoFocus
                                    placeholder="email@contoh.com"
                                />

                                <InputError message={errors.email} />
                            </div>

                            <div className="my-6 flex items-center justify-start">
                                <Button
                                    size="lg"
                                    className="w-full"
                                    disabled={processing}
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing && <Spinner />}
                                    Kirim tautan atur ulang
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <p className="text-center text-sm text-muted-foreground">
                    Tidak bisa membuka email?{' '}
                    <a
                        href={whatsAppUrl(
                            lpk.whatsapp,
                            'Halo admin, saya lupa kata sandi akun pendaftaran Pelatihan Bahasa Jepang Gratis.',
                        )}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-foreground underline decoration-neutral-300 underline-offset-4 hover:decoration-current dark:decoration-neutral-500"
                    >
                        Hubungi admin via WhatsApp
                    </a>
                </p>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>Atau kembali ke</span>
                    <TextLink href={login()}>halaman masuk</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Lupa kata sandi',
    description:
        'Masukkan email akunmu. Kami akan mengirim tautan untuk membuat kata sandi baru.',
};
