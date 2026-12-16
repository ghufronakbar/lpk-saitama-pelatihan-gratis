import { Form, Head, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { normalizePhone, whatsAppUrl } from '@/lib/phone';
import { cn } from '@/lib/utils';
import { login, register } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
    /** Terisi otomatis dari tautan referral (?ref=KODE). */
    referralCode: string;
    /** URL halaman ini membawa ?ref=KODE, jadi kodenya tidak bisa diubah. */
    referralLocked: boolean;
};

const askReferralCode =
    'Halo admin LPK Saitama, saya ingin mendaftar Program Pelatihan Bahasa Jepang Gratis. Boleh minta kode referral?';

export default function Register({
    passwordRules,
    referralCode,
    referralLocked,
}: Props) {
    const { lpk } = usePage().props;

    const askAdminLink = (
        <a
            href={whatsAppUrl(lpk.whatsapp, askReferralCode)}
            target="_blank"
            rel="noreferrer"
            className="text-foreground underline underline-offset-4"
        >
            Minta ke admin lewat WhatsApp
        </a>
    );

    return (
        <>
            <Head title="Daftar" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nama lengkap</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Sesuai KTP"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    autoCapitalize="none"
                                    name="email"
                                    placeholder="email@contoh.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">Nomor WhatsApp</Label>
                                <Input
                                    id="phone"
                                    type="tel"
                                    inputMode="tel"
                                    required
                                    tabIndex={3}
                                    autoComplete="tel"
                                    name="phone"
                                    placeholder="081234567890"
                                    aria-describedby="phone-hint"
                                    onBlur={(event) => {
                                        const value = event.currentTarget.value;

                                        if (value.trim() !== '') {
                                            event.currentTarget.value =
                                                normalizePhone(value);
                                        }
                                    }}
                                />
                                <p
                                    id="phone-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    Pastikan nomor aktif di WhatsApp. Admin akan
                                    menghubungimu lewat nomor ini.
                                </p>
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Kata sandi</Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    name="password"
                                    placeholder="Minimal 8 karakter"
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Ulangi kata sandi
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    required
                                    tabIndex={5}
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder="Ketik ulang kata sandi"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="referral_code">
                                    Kode referral
                                </Label>
                                <Input
                                    id="referral_code"
                                    type="text"
                                    required
                                    readOnly={referralLocked}
                                    tabIndex={6}
                                    autoComplete="off"
                                    autoCapitalize="characters"
                                    spellCheck={false}
                                    maxLength={20}
                                    name="referral_code"
                                    defaultValue={referralCode}
                                    placeholder="Contoh: BUDI01"
                                    className={cn(
                                        'font-mono tracking-wider uppercase placeholder:font-sans placeholder:tracking-normal placeholder:normal-case',
                                        referralLocked &&
                                            'cursor-not-allowed bg-muted',
                                    )}
                                    aria-describedby="referral-hint"
                                    aria-invalid={
                                        errors.referral_code ? true : undefined
                                    }
                                    onBlur={(event) => {
                                        event.currentTarget.value =
                                            event.currentTarget.value
                                                .replace(/\s+/g, '')
                                                .toUpperCase();
                                    }}
                                />
                                <p
                                    id="referral-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    {!referralLocked ? (
                                        <>
                                            Kode dari orang atau pihak yang
                                            mengajakmu mendaftar. Belum punya?{' '}
                                            {askAdminLink}.
                                        </>
                                    ) : errors.referral_code ? (
                                        // Jalan keluar jika kode di tautan salah atau nonaktif:
                                        // pindah ke /register tanpa ?ref=, isian lain tetap ada.
                                        <>
                                            Kode dari tautan ini tidak bisa
                                            dipakai.{' '}
                                            <TextLink
                                                href={register()}
                                                preserveState
                                                preserveScroll
                                            >
                                                Pakai kode lain
                                            </TextLink>
                                            . Belum punya? {askAdminLink}.
                                        </>
                                    ) : (
                                        'Terisi otomatis dari tautan yang kamu buka dan tidak bisa diubah.'
                                    )}
                                </p>
                                <InputError message={errors.referral_code} />
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="mt-2 w-full"
                                tabIndex={7}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Buat akun
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Sudah punya akun?{' '}
                            <TextLink href={login()} tabIndex={8}>
                                Masuk
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Buat akun',
    description:
        'Gratis. Setelah membuat akun, kamu bisa langsung mengisi formulir pendaftaran.',
};
