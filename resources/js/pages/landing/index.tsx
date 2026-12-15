import { Head, Link, usePage } from '@inertiajs/react';
import {
    Camera,
    CircleCheck,
    ExternalLink,
    FileCheck2,
    Plus,
    Save,
} from 'lucide-react';
import type { ReactNode } from 'react';
import PrimaryCta from '@/components/landing/primary-cta';
import Reveal from '@/components/landing/reveal';
import {
    aboutStats,
    benefits,
    documentRules,
    documents,
    faqs,
    photoTips,
    steps,
    whatsAppGreeting,
} from '@/content/landing';
import PublicLayout from '@/layouts/public-layout';
import { whatsAppUrl } from '@/lib/phone';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import type { Contact } from '@/types';
import castle from '../../../images/landing/castle.webp';
import pagoda from '../../../images/landing/pagoda.webp';
import partners from '../../../images/landing/partners.webp';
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
            {/* Strip kuning di sisi kiri, seperti banner resmi */}
            <div
                aria-hidden
                className="absolute inset-y-0 left-0 w-2.5 bg-sun-400 sm:w-4 lg:w-10"
            />
            <div
                aria-hidden
                className="absolute inset-0 -z-10 bg-[radial-gradient(var(--color-navy-100)_1.2px,transparent_1.2px)] [mask-image:linear-gradient(to_bottom,black,transparent_80%)] [background-size:22px_22px] dark:bg-[radial-gradient(var(--color-navy-800)_1.2px,transparent_1.2px)]"
            />

            <div className="relative mx-auto max-w-5xl px-6 pt-10 pb-52 text-center sm:px-12 sm:pt-14 sm:pb-64 lg:pb-60">
                <img
                    src={partners}
                    alt="PT Saitama Juara Mendunia, Kementerian Ketenagakerjaan Republik Indonesia, dan IM Japan"
                    width={637}
                    height={88}
                    className="mx-auto h-8 w-auto rounded-full bg-white px-3 py-1 shadow-sm ring-1 ring-navy-100 sm:h-11 sm:px-4 dark:ring-0"
                />

                <p className="mt-8 inline-flex items-center gap-2 rounded-full bg-navy-50 px-3.5 py-1.5 text-xs font-bold text-navy-700 sm:text-sm dark:bg-navy-900 dark:text-navy-100">
                    <span className="size-2 animate-pulse rounded-full bg-momiji-500" />
                    LPK Saitama Magelang · Pendaftaran dibuka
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
                    className="mt-6 text-sm font-semibold tracking-[0.4em] text-momiji-500 dark:text-sun-400"
                >
                    日本語を学ぼう
                </p>

                <p className="mx-auto mt-3 max-w-2xl text-base text-pretty text-muted-foreground sm:text-lg">
                    Belajar bahasa Jepang bersama{' '}
                    <strong className="text-foreground">
                        LPK Saitama Magelang
                    </strong>
                    , mitra IM Japan sejak {since}. Daftar online langsung dari
                    HP, tanpa biaya.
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
                            <CircleCheck className="size-4 text-momiji-500 dark:text-sun-400" />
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
    className?: string;
    children: ReactNode;
};

function Section({
    id,
    eyebrow,
    title,
    intro,
    className,
    children,
}: SectionProps) {
    return (
        <section
            id={id}
            className={cn('scroll-mt-16 py-16 sm:py-24', className)}
        >
            <div className="mx-auto max-w-6xl px-6 sm:px-10">
                <Reveal className="mx-auto max-w-2xl text-center">
                    <Eyebrow>{eyebrow}</Eyebrow>
                    <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-balance text-navy-800 sm:text-4xl dark:text-white">
                        {title}
                    </h2>
                    {intro && (
                        <p className="mt-4 text-pretty text-muted-foreground">
                            {intro}
                        </p>
                    )}
                </Reveal>
                <div className="mt-12">{children}</div>
            </div>
        </section>
    );
}

function Eyebrow({ children }: { children: ReactNode }) {
    return (
        <p className="text-sm font-bold tracking-[0.2em] text-momiji-500 uppercase dark:text-sun-400">
            {children}
        </p>
    );
}

function Benefits() {
    return (
        <Section
            id="keunggulan"
            eyebrow="Kenapa ikut?"
            title="Belajar bahasa Jepang tanpa biaya, dari dasar"
            intro="Program ini dirancang untuk kamu yang ingin mulai belajar bahasa Jepang dengan serius bersama lembaga yang sudah berpengalaman."
        >
            <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {benefits.map((benefit, index) => (
                    <li key={benefit.title}>
                        <Reveal delay={index * 80} className="h-full">
                            <div className="h-full rounded-2xl border bg-card p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                                <span className="grid size-12 place-items-center rounded-xl border-2 border-navy-800 bg-sun-400 text-navy-900">
                                    <benefit.icon className="size-6" />
                                </span>
                                <h3 className="mt-5 text-lg font-bold text-navy-800 dark:text-white">
                                    {benefit.title}
                                </h3>
                                <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                    {benefit.body}
                                </p>
                            </div>
                        </Reveal>
                    </li>
                ))}
            </ul>
        </Section>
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
                            <span className="mt-4 text-xs font-bold tracking-wider text-momiji-500 uppercase dark:text-sun-400">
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
            eyebrow="Siapkan dulu"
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

                <Reveal className="rounded-2xl bg-navy-800 p-6 text-white sm:p-8 dark:bg-navy-900">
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
        </Section>
    );
}

function About({ since, contact }: { since: number; contact: Contact }) {
    return (
        <section
            id="tentang"
            className="scroll-mt-16 overflow-hidden bg-navy-50/60 py-16 sm:py-24 dark:bg-navy-900/40"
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
                    <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-navy-800 sm:text-4xl dark:text-white">
                        LPK Saitama Magelang
                    </h2>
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
