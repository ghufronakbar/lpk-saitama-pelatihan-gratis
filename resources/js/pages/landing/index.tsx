import { Head, Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    Camera,
    CircleCheck,
    ExternalLink,
    FileCheck2,
    GraduationCap,
    Mars,
    Plus,
    Printer,
    Save,
    Venus,
} from 'lucide-react';
import type { ReactNode } from 'react';
import PartnerLogos from '@/components/landing/partner-logos';
import PrimaryCta from '@/components/landing/primary-cta';
import Reveal from '@/components/landing/reveal';
import {
    aboutStats,
    benefits,
    documentRules,
    documents,
    educationRequirement,
    faqs,
    intake,
    photoTips,
    physicalRequirements,
    programSummary,
    recruitmentCopies,
    steps,
    whatsAppGreeting,
} from '@/content/landing';
import type { Benefit, PhysicalRequirement } from '@/content/landing';
import PublicLayout from '@/layouts/public-layout';
import { whatsAppUrl } from '@/lib/phone';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import type { Contact } from '@/types';
import castle from '../../../images/landing/castle.webp';
import pagoda from '../../../images/landing/pagoda.webp';
import peserta1280 from '../../../images/landing/peserta-1280.webp';
import peserta768 from '../../../images/landing/peserta-768.webp';
import tim1280 from '../../../images/landing/tim-1280.webp';
import tim768 from '../../../images/landing/tim-768.webp';

type Props = { contact: Contact; since: number };

export default function Landing({ contact, since }: Props) {
    return (
        <PublicLayout contact={contact}>
            <Head title="Pelatihan Bahasa Jepang Gratis" />
            <Hero since={since} />
            <Benefits />
            <Requirements />
            <Steps />
            <Documents />
            <About since={since} contact={contact} />
            <Faq contact={contact} />
            <ClosingCta />
        </PublicLayout>
    );
}

function Hero({ since }: { since: number }) {
    const { auth } = usePage().props;

    return (
        <section className="relative isolate overflow-hidden bg-white dark:bg-navy-950">
            {/* Pita samping poster: kuning, dengan blok navy dan sedikit merah */}
            <div
                aria-hidden
                className="absolute inset-y-0 left-0 flex w-2.5 flex-col bg-sun-400 sm:w-4 lg:w-10"
            >
                <span className="mt-[42vh] h-6 bg-momiji-400 sm:h-8" />
                <span className="h-40 bg-navy-700 sm:h-56" />
            </div>
            <div
                aria-hidden
                className="absolute inset-0 -z-10 bg-[radial-gradient(var(--color-navy-100)_1.2px,transparent_1.2px)] [mask-image:linear-gradient(to_bottom,black,transparent_80%)] [background-size:22px_22px] dark:bg-[radial-gradient(var(--color-navy-800)_1.2px,transparent_1.2px)]"
            />

            <div className="relative mx-auto max-w-5xl px-6 pt-8 pb-52 text-center sm:px-12 sm:pt-12 sm:pb-64 lg:pb-60">
                <PartnerLogos />

                <p className="mt-8 inline-flex items-center gap-2 rounded-full bg-navy-50 px-3.5 py-1.5 text-xs font-bold text-navy-700 sm:text-sm dark:bg-navy-900 dark:text-navy-100">
                    <span className="size-2 animate-pulse rounded-full bg-momiji-500" />
                    Pendaftaran dibuka
                </p>

                <h1 className="mt-6 font-extrabold tracking-tight uppercase">
                    <span className="block text-2xl text-banner sm:text-4xl lg:text-5xl">
                        Program Pelatihan
                    </span>
                    <span className="mt-1 block text-5xl leading-[0.95] text-banner sm:text-7xl lg:text-8xl">
                        Bahasa Jepang
                    </span>
                    <span className="mt-5 inline-block -rotate-2 rounded-2xl border-[3px] border-navy-800 bg-sun-400 px-6 py-1 text-4xl text-navy-900 shadow-[0_6px_0_var(--color-navy-800)] sm:text-6xl lg:text-7xl">
                        Gratis
                    </span>
                </h1>

                <p
                    lang="ja"
                    aria-hidden
                    className="mt-6 text-sm font-semibold tracking-[0.4em] text-royal-600 dark:text-sun-400"
                >
                    日本語を学ぼう
                </p>

                <p className="mx-auto mt-3 max-w-2xl text-base text-pretty text-muted-foreground sm:text-lg">
                    {programSummary} bersama{' '}
                    <strong className="text-foreground">
                        LPK Saitama Magelang
                    </strong>
                    , mitra IM Japan sejak {since}. Daftar online langsung dari
                    HP, tanpa biaya.
                </p>

                <p className="mt-7 inline-flex items-center gap-3 rounded-xl border-l-8 border-sun-400 bg-navy-700 py-3 pr-5 pl-4 text-left text-white shadow-md dark:bg-navy-800">
                    <CalendarDays className="size-7 shrink-0 text-sun-400" />
                    <span className="leading-tight">
                        <span className="block text-sm text-navy-100">
                            {intake.label}
                        </span>
                        <strong className="block text-lg font-extrabold sm:text-xl">
                            {intake.date}
                        </strong>
                    </span>
                </p>

                <div className="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
                    <PrimaryCta size="lg" />
                    {!auth.user && (
                        <Link
                            href={login()}
                            className="rounded-md px-2 py-1 text-sm font-semibold text-navy-700 underline-offset-4 hover:underline dark:text-navy-100"
                        >
                            Sudah punya akun? Masuk
                        </Link>
                    )}
                </div>

                <ul className="mt-8 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-medium text-navy-800 dark:text-navy-100">
                    {[
                        'Tanpa biaya pendaftaran',
                        'Progres tersimpan otomatis',
                        'Bisa diisi dari HP',
                    ].map((item) => (
                        <li key={item} className="flex items-center gap-1.5">
                            <CircleCheck className="size-4 text-royal-600 dark:text-sun-400" />
                            {item}
                        </li>
                    ))}
                </ul>
            </div>

            <img
                src={castle}
                alt=""
                aria-hidden
                width={476}
                height={363}
                decoding="async"
                className="pointer-events-none absolute bottom-0 left-2.5 w-[52%] max-w-[420px] select-none sm:left-4 sm:w-[40%] lg:left-10 lg:w-[30%]"
            />
            <img
                src={pagoda}
                alt=""
                aria-hidden
                width={290}
                height={513}
                decoding="async"
                className="pointer-events-none absolute right-0 bottom-0 h-52 w-auto select-none sm:h-72 lg:h-96"
            />
        </section>
    );
}

type SectionProps = {
    id: string;
    eyebrow: string;
    title: string;
    intro?: ReactNode;
    /** `navy`: latar navy penuh untuk section yang perlu paling menonjol. */
    tone?: 'default' | 'navy';
    className?: string;
    children: ReactNode;
};

function Section({
    id,
    eyebrow,
    title,
    intro,
    tone = 'default',
    className,
    children,
}: SectionProps) {
    const navy = tone === 'navy';

    return (
        <section
            id={id}
            className={cn(
                'scroll-mt-20 py-16 sm:py-24',
                navy && 'bg-navy-700 text-white dark:bg-navy-900',
                className,
            )}
        >
            <div className="mx-auto max-w-6xl px-6 sm:px-10">
                <Reveal className="mx-auto max-w-2xl text-center">
                    <Eyebrow onNavy={navy}>{eyebrow}</Eyebrow>
                    <h2
                        className={cn(
                            'mt-2 text-3xl font-extrabold tracking-tight text-balance sm:text-4xl',
                            navy
                                ? 'text-white'
                                : 'text-royal-600 dark:text-white',
                        )}
                    >
                        {title}
                    </h2>
                    <TitleRule onNavy={navy} className="mx-auto" />
                    {intro && (
                        <p
                            className={cn(
                                'mt-4 text-pretty',
                                navy
                                    ? 'text-navy-100'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {intro}
                        </p>
                    )}
                </Reveal>
                <div className="mt-12">{children}</div>
            </div>
        </section>
    );
}

/** Label bagian: kotak navy berhuruf putih, seperti "BENEFIT PELATIHAN" di poster. */
function Eyebrow({
    children,
    onNavy = false,
}: {
    children: ReactNode;
    onNavy?: boolean;
}) {
    return (
        <p
            className={cn(
                'inline-block rounded-sm px-3 py-1.5 text-xs font-bold tracking-[0.18em] uppercase sm:text-sm',
                onNavy
                    ? 'bg-sun-400 text-navy-900'
                    : 'bg-navy-700 text-white dark:bg-sun-400 dark:text-navy-900',
            )}
        >
            {children}
        </p>
    );
}

/** Garis bawah judul: kuning panjang dan biru pendek, seperti pemisah di poster. */
function TitleRule({
    onNavy = false,
    className,
}: {
    onNavy?: boolean;
    className?: string;
}) {
    return (
        <span aria-hidden className={cn('mt-4 flex h-1.5 w-28', className)}>
            <span className="flex-[3] bg-sun-400" />
            <span
                className={cn(
                    'flex-1',
                    onNavy ? 'bg-white' : 'bg-royal-600 dark:bg-white',
                )}
            />
        </span>
    );
}

function Benefits() {
    return (
        <Section
            id="keunggulan"
            eyebrow="Benefit pelatihan"
            title="Gratis, dan semua kebutuhanmu disediakan"
            intro={`${programSummary}. Selama pelatihan, kamu mendapat:`}
            tone="navy"
        >
            <ul className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                {benefits.map((benefit, index) => (
                    <li
                        key={benefit.strong + benefit.lead}
                        className={cn(benefit.featured && 'col-span-2')}
                    >
                        <Reveal delay={index * 60} className="h-full">
                            <BenefitCard benefit={benefit} />
                        </Reveal>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

function BenefitCard({ benefit }: { benefit: Benefit }) {
    if (benefit.featured) {
        return (
            <div className="flex h-full items-center gap-4 rounded-2xl border-[3px] border-navy-950 bg-sun-400 p-5 text-navy-900 shadow-[0_6px_0_var(--color-navy-950)] sm:p-6">
                <span className="grid size-14 shrink-0 place-items-center rounded-xl bg-navy-800 text-sun-400">
                    <benefit.icon className="size-7" />
                </span>
                <p className="text-xl font-extrabold uppercase sm:text-2xl">
                    {benefit.lead}{' '}
                    <mark className="rounded-md bg-momiji-500 box-decoration-clone px-1.5 text-white">
                        {benefit.strong}
                    </mark>{' '}
                    {benefit.tail}
                </p>
            </div>
        );
    }

    return (
        <div className="flex h-full flex-col items-start gap-3 rounded-2xl bg-white p-4 text-navy-900 shadow-sm sm:flex-row sm:items-center sm:gap-4 sm:p-5 dark:bg-navy-950 dark:text-white dark:ring-1 dark:ring-white/10">
            <span className="grid size-12 shrink-0 place-items-center rounded-xl border-2 border-navy-800 bg-sun-400 text-navy-900">
                <benefit.icon className="size-6" />
            </span>
            <p className="leading-snug font-bold uppercase sm:text-lg">
                {benefit.lead}{' '}
                <mark className="rounded bg-sun-400 box-decoration-clone px-1 text-navy-900">
                    {benefit.strong}
                </mark>
                {benefit.tail && ` ${benefit.tail}`}
            </p>
        </div>
    );
}

function Requirements() {
    return (
        <Section
            id="persyaratan"
            eyebrow="Siapa yang bisa ikut?"
            title="Persyaratan calon peserta"
            intro="Pastikan kamu memenuhi persyaratan berikut sebelum mendaftar."
        >
            <div className="mx-auto max-w-5xl">
                <Reveal className="flex flex-col items-start gap-4 rounded-2xl border-[3px] border-navy-800 bg-sun-400 p-5 text-navy-900 shadow-[0_6px_0_var(--color-navy-800)] sm:flex-row sm:items-center sm:p-6">
                    <span className="grid size-14 shrink-0 place-items-center rounded-xl bg-navy-800 text-sun-400">
                        <GraduationCap className="size-7" />
                    </span>
                    <div>
                        <p className="text-sm font-bold tracking-wider uppercase">
                            Pendidikan terakhir
                        </p>
                        <p className="text-2xl font-extrabold sm:text-3xl">
                            {educationRequirement}
                        </p>
                    </div>
                </Reveal>

                <Reveal className="mt-8 overflow-hidden rounded-2xl border bg-card shadow-sm">
                    <h3 className="border-b-4 border-sun-400 bg-royal-600 px-5 py-4 text-lg font-extrabold text-white uppercase sm:px-6 dark:bg-royal-700">
                        Persyaratan fisik
                    </h3>
                    <div
                        aria-hidden
                        className="hidden grid-cols-[13rem_1fr_1fr] border-b bg-royal-50 text-sm font-bold text-royal-700 md:grid dark:bg-navy-900/60 dark:text-navy-100"
                    >
                        <span className="px-6 py-3">Kriteria</span>
                        <span className="flex items-center gap-1.5 px-6 py-3">
                            <Mars className="size-4" /> Laki-laki
                        </span>
                        <span className="flex items-center gap-1.5 px-6 py-3">
                            <Venus className="size-4" /> Perempuan
                        </span>
                    </div>
                    <ul className="divide-y">
                        {physicalRequirements.map((requirement) => (
                            <RequirementRow
                                key={requirement.label}
                                requirement={requirement}
                            />
                        ))}
                    </ul>
                </Reveal>

                <Reveal className="mt-8 flex flex-col items-center gap-3 text-center">
                    <p className="font-semibold text-navy-800 dark:text-white">
                        Memenuhi persyaratan di atas? Daftar sekarang, gratis.
                    </p>
                    <PrimaryCta />
                </Reveal>
            </div>
        </Section>
    );
}

function RequirementRow({ requirement }: { requirement: PhysicalRequirement }) {
    const valueClass = 'px-5 pb-4 text-sm sm:px-6 md:py-4 md:text-base';
    const genderLabel = (icon: ReactNode, text: string) => (
        <span className="mb-1 flex items-center gap-1 text-xs font-bold tracking-wide text-muted-foreground uppercase md:sr-only">
            {icon}
            {text}
        </span>
    );

    return (
        <li className="grid grid-cols-2 md:grid-cols-[13rem_1fr_1fr]">
            <p className="col-span-2 flex items-center gap-2.5 px-5 pt-4 pb-2 font-bold text-navy-800 sm:px-6 md:col-span-1 md:items-start md:pb-4 dark:text-white">
                <requirement.icon className="size-5 shrink-0 text-royal-600 dark:text-sun-400" />
                {requirement.label}
            </p>
            {'both' in requirement ? (
                <p className={cn(valueClass, 'col-span-2')}>
                    {genderLabel(null, 'Laki-laki & perempuan')}
                    {requirement.both}
                </p>
            ) : (
                <>
                    <p className={valueClass}>
                        {genderLabel(
                            <Mars className="size-3.5" />,
                            'Laki-laki',
                        )}
                        {requirement.male}
                    </p>
                    <p className={valueClass}>
                        {genderLabel(
                            <Venus className="size-3.5" />,
                            'Perempuan',
                        )}
                        {requirement.female}
                    </p>
                </>
            )}
        </li>
    );
}

function Steps() {
    return (
        <Section
            id="alur"
            eyebrow="Alur pendaftaran"
            title="4 langkah, semuanya online"
            className="bg-navy-50/60 dark:bg-navy-900/40"
        >
            <ol className="relative grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                <div
                    aria-hidden
                    className="absolute top-7 right-[12.5%] left-[12.5%] hidden h-0.5 bg-[repeating-linear-gradient(90deg,var(--color-navy-300)_0_8px,transparent_8px_16px)] lg:block"
                />
                {steps.map((step, index) => (
                    <li key={step.title}>
                        <Reveal
                            delay={index * 100}
                            className="relative flex flex-col items-center text-center"
                        >
                            <span className="relative grid size-14 place-items-center rounded-full border-4 border-navy-50 bg-navy-700 text-white shadow-md dark:border-navy-900">
                                <step.icon className="size-6" />
                            </span>
                            <span className="mt-4 text-xs font-bold tracking-wider text-royal-600 uppercase dark:text-sun-400">
                                Langkah {index + 1}
                            </span>
                            <h3 className="mt-1 text-lg font-bold text-navy-800 dark:text-white">
                                {step.title}
                            </h3>
                            <p className="mt-2 max-w-64 text-sm text-muted-foreground">
                                {step.body}
                            </p>
                        </Reveal>
                    </li>
                ))}
            </ol>

            <Reveal className="mt-14 flex flex-col items-start gap-5 rounded-2xl border border-dashed border-navy-300 bg-background p-6 sm:flex-row sm:items-center sm:justify-between dark:border-navy-700">
                <div className="flex gap-4">
                    <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-navy-100 text-navy-700 dark:bg-navy-800 dark:text-sun-400">
                        <Save className="size-5" />
                    </span>
                    <div>
                        <p className="font-bold text-navy-800 dark:text-white">
                            Tidak harus selesai sekali duduk
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Setiap langkah tersimpan otomatis. Lanjutkan kapan
                            saja, bahkan dari HP lain dengan akun yang sama.
                        </p>
                    </div>
                </div>
                <PrimaryCta tone="navy" className="shrink-0 max-sm:w-full" />
            </Reveal>
        </Section>
    );
}

function Documents() {
    return (
        <Section
            id="berkas"
            eyebrow="Persyaratan administrasi"
            title="5 berkas yang perlu kamu foto"
            intro="Siapkan berkas berikut sebelum mulai supaya pendaftaran lebih cepat. Semua berkas wajib diupload."
        >
            <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                <ul className="grid gap-3 sm:grid-cols-2">
                    {documents.map((document, index) => (
                        <li key={document.name}>
                            <Reveal
                                delay={index * 60}
                                className="flex h-full items-start gap-3 rounded-xl border bg-card p-4"
                            >
                                <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-navy-700 text-sm font-bold text-white">
                                    {index + 1}
                                </span>
                                <div>
                                    <p className="font-bold text-navy-800 dark:text-white">
                                        {document.name}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {document.note}
                                    </p>
                                </div>
                            </Reveal>
                        </li>
                    ))}
                    <li>
                        <Reveal
                            delay={documents.length * 60}
                            className="flex h-full items-center gap-3 rounded-xl border-2 border-navy-800 bg-sun-400 p-4 text-navy-900"
                        >
                            <FileCheck2 className="size-6 shrink-0" />
                            <p className="text-sm font-bold">{documentRules}</p>
                        </Reveal>
                    </li>
                </ul>

                <Reveal className="rounded-2xl bg-navy-700 p-6 text-white sm:p-8 dark:bg-navy-900">
                    <span className="grid size-12 place-items-center rounded-xl bg-sun-400 text-navy-900">
                        <Camera className="size-6" />
                    </span>
                    <h3 className="mt-5 text-xl font-bold">Tips foto berkas</h3>
                    <ul className="mt-4 space-y-3">
                        {photoTips.map((tip) => (
                            <li
                                key={tip}
                                className="flex gap-2.5 text-navy-100"
                            >
                                <CircleCheck className="mt-0.5 size-5 shrink-0 text-sun-400" />
                                {tip}
                            </li>
                        ))}
                    </ul>
                    <p className="mt-6 border-t border-white/15 pt-4 text-sm text-navy-200">
                        Foto dari kamera HP otomatis diperkecil saat diupload,
                        jadi tetap ringan walau sinyal lemah.
                    </p>
                </Reveal>
            </div>

            <Reveal className="mt-6 flex flex-col gap-4 rounded-2xl border border-dashed border-navy-300 bg-navy-50/60 p-6 sm:flex-row sm:items-start dark:border-navy-700 dark:bg-navy-900/40">
                <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-navy-100 text-navy-700 dark:bg-navy-800 dark:text-sun-400">
                    <Printer className="size-5" />
                </span>
                <div>
                    <p className="font-bold text-navy-800 dark:text-white">
                        Bawa fotokopinya saat proses rekrutmen
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Masing-masing 1 lembar:
                    </p>
                    <ul className="mt-3 flex flex-wrap gap-2">
                        {recruitmentCopies.map((item) => (
                            <li
                                key={item}
                                className="rounded-full border bg-background px-3 py-1 text-sm font-medium text-navy-800 dark:text-navy-100"
                            >
                                {item}
                            </li>
                        ))}
                    </ul>
                </div>
            </Reveal>
        </Section>
    );
}

function About({ since, contact }: { since: number; contact: Contact }) {
    return (
        <section
            id="tentang"
            className="scroll-mt-20 overflow-hidden bg-navy-50/60 py-16 sm:py-24 dark:bg-navy-900/40"
        >
            <div className="mx-auto grid max-w-6xl items-center gap-14 px-6 sm:px-10 lg:grid-cols-2">
                <Reveal className="relative mr-4 mb-8 sm:mr-8">
                    <div
                        aria-hidden
                        className="absolute -top-4 -left-4 -z-0 size-28 rounded-2xl bg-sun-400"
                    />
                    <img
                        src={peserta1280}
                        srcSet={`${peserta768} 768w, ${peserta1280} 1280w`}
                        sizes="(min-width: 1024px) 540px, 92vw"
                        alt="Peserta pelatihan LPK Saitama berfoto bersama di aula"
                        width={1280}
                        height={678}
                        loading="lazy"
                        decoding="async"
                        className="relative aspect-[16/10] w-full rounded-2xl object-cover shadow-xl ring-1 ring-black/5"
                    />
                    <img
                        src={tim768}
                        srcSet={`${tim768} 768w, ${tim1280} 1280w`}
                        sizes="(min-width: 1024px) 250px, 45vw"
                        alt="Tim PT Saitama Juara Mendunia pada acara grand opening kantor baru"
                        width={768}
                        height={546}
                        loading="lazy"
                        decoding="async"
                        className="absolute -right-4 -bottom-10 aspect-[4/3] w-[46%] rounded-xl border-4 border-background object-cover shadow-lg sm:-right-8"
                    />
                </Reveal>

                <Reveal>
                    <Eyebrow>Tentang kami</Eyebrow>
                    <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-royal-600 sm:text-4xl dark:text-white">
                        LPK Saitama Magelang
                    </h2>
                    <TitleRule />
                    {/* TODO-KONTEN: paragraf profil disetujui tim LPK (riset/05). */}
                    <p className="mt-4 leading-relaxed text-pretty text-muted-foreground">
                        Sejak {since}, LPK Saitama di Magelang telah melatih
                        ribuan anak muda Indonesia, mulai dari bahasa, fisik,
                        mental, hingga sikap kerja, untuk siap magang ke Jepang
                        melalui jalur resmi IM Japan.
                    </p>
                    <p className="mt-3 leading-relaxed text-pretty text-muted-foreground">
                        Program Pelatihan Bahasa Jepang Gratis ini membuka
                        kesempatan belajar untuk lebih banyak anak muda, sebagai
                        langkah pertama menuju Jepang.
                    </p>

                    <dl className="mt-8 grid grid-cols-2 gap-4">
                        {aboutStats(since).map((stat) => (
                            <div
                                key={stat.label}
                                className="flex flex-col rounded-xl border bg-card p-4"
                            >
                                <dt className="text-sm text-muted-foreground">
                                    {stat.label}
                                </dt>
                                <dd className="order-first text-2xl font-extrabold text-navy-700 dark:text-sun-400">
                                    {stat.value}
                                </dd>
                            </div>
                        ))}
                    </dl>

                    <a
                        href={contact.links.company}
                        target="_blank"
                        rel="noopener"
                        className="mt-8 inline-flex items-center gap-2 rounded-md font-semibold text-navy-700 underline-offset-4 hover:underline dark:text-sun-400"
                    >
                        Kenali PT Saitama lebih lanjut
                        <ExternalLink className="size-4" />
                    </a>
                </Reveal>
            </div>
        </section>
    );
}

function Faq({ contact }: { contact: Contact }) {
    return (
        <Section id="faq" eyebrow="FAQ" title="Pertanyaan yang sering diajukan">
            <Reveal className="mx-auto max-w-3xl divide-y rounded-2xl border bg-card">
                {faqs.map((faq) => (
                    <details key={faq.q} className="group px-5 sm:px-6">
                        <summary className="flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-bold text-navy-800 marker:hidden dark:text-white [&::-webkit-details-marker]:hidden">
                            {faq.q}
                            <Plus className="size-5 shrink-0 text-navy-500 transition-transform group-open:rotate-45 dark:text-sun-400" />
                        </summary>
                        <p className="-mt-1 pb-5 leading-relaxed text-muted-foreground">
                            {faq.a}
                        </p>
                    </details>
                ))}
            </Reveal>
            <p className="mt-8 text-center text-sm text-muted-foreground">
                Masih ada pertanyaan?{' '}
                <a
                    href={whatsAppUrl(contact.whatsapp, whatsAppGreeting)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="font-semibold text-navy-700 underline underline-offset-4 dark:text-sun-400"
                >
                    Tanya admin lewat WhatsApp
                </a>
            </p>
        </Section>
    );
}

function ClosingCta() {
    return (
        <section className="px-4 pb-20 sm:px-10 sm:pb-24">
            <Reveal className="relative mx-auto max-w-6xl overflow-hidden rounded-3xl border-[3px] border-navy-800 bg-sun-400 px-6 py-14 text-center text-navy-900 shadow-[0_8px_0_var(--color-navy-800)] sm:px-12 sm:py-20">
                <span
                    aria-hidden
                    lang="ja"
                    className="pointer-events-none absolute -right-6 -bottom-12 text-[9rem] leading-none font-black text-navy-900/[0.07] select-none sm:text-[12rem]"
                >
                    頑張って
                </span>
                <h2 className="relative text-3xl font-extrabold tracking-tight text-balance sm:text-5xl">
                    Mulai langkah pertamamu ke Jepang
                </h2>
                <p className="relative mx-auto mt-4 max-w-xl text-navy-800">
                    Daftar gratis, isi dari HP, dan lanjutkan kapan saja.
                    Progresmu tersimpan otomatis.
                </p>
                <div className="relative mt-8 flex justify-center">
                    <PrimaryCta tone="navy" size="lg" />
                </div>
            </Reveal>
        </section>
    );
}
