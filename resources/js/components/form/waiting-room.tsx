import { usePage } from '@inertiajs/react';
import {
    ChevronDown,
    CircleCheck,
    Hourglass,
    MessageCircle,
    SearchCheck,
    Info,
} from 'lucide-react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { formatDateTime } from '@/lib/date';
import { whatsAppUrl } from '@/lib/phone';
import { cn } from '@/lib/utils';
import type {
    ApplicationProps,
    ApplicationStatus,
    DocumentSlot,
    FormOptions,
} from '@/types';
import ApplicationSummary from './application-summary';

type Props = {
    application: ApplicationProps;
    documents: DocumentSlot[];
    options: FormOptions;
};

const CONTENT: Record<
    Exclude<ApplicationStatus, 'draft'>,
    { icon: typeof Hourglass; title: string; body: string; tone: string }
> = {
    submitted: {
        icon: Hourglass,
        title: 'Pendaftaran kamu sudah kami terima',
        body: 'Tim kami sedang memeriksa data dan berkasmu. Kami akan menghubungimu lewat WhatsApp. Pastikan nomormu tetap aktif.',
        tone: 'bg-sun-100 text-navy-800 dark:bg-navy-800 dark:text-sun-400',
    },
    in_review: {
        icon: SearchCheck,
        title: 'Pendaftaran kamu sedang diproses',
        body: 'Tim kami sedang menilai pendaftaranmu. Kami akan menghubungimu lewat WhatsApp. Pastikan nomormu tetap aktif.',
        tone: 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-300',
    },
    accepted: {
        icon: CircleCheck,
        title: 'Selamat! Kamu dinyatakan diterima',
        body: 'Tim kami akan menghubungimu lewat WhatsApp untuk langkah berikutnya.',
        tone: 'bg-green-100 text-green-900 dark:bg-green-950 dark:text-green-300',
    },
    rejected: {
        icon: Info,
        title: 'Mohon maaf, pendaftaran kamu belum dapat kami terima',
        body: 'Terima kasih sudah mendaftar. Jika ada pertanyaan, kamu bisa menghubungi admin lewat WhatsApp.',
        tone: 'bg-muted text-foreground',
    },
};

/** Tampilan /form setelah pendaftaran dikirim. Data tidak bisa diubah lagi. */
export default function WaitingRoom({
    application,
    documents,
    options,
}: Props) {
    const { auth, lpk } = usePage().props;
    const status =
        application.status === 'draft' ? 'submitted' : application.status;
    const content = CONTENT[status];
    const Icon = content.icon;
    const greeting = `Halo Admin ${lpk.name}, saya ${auth.user.name} dengan nomor pendaftaran ${application.reference}. Saya ingin bertanya tentang pendaftaran Pelatihan Bahasa Jepang Gratis.`;

    return (
        <div className="mx-auto grid w-full max-w-2xl gap-6 p-4 sm:p-6">
            <section className="grid justify-items-center gap-4 rounded-xl border p-6 text-center sm:p-8">
                <div
                    className={cn(
                        'flex size-16 items-center justify-center rounded-full',
                        content.tone,
                    )}
                >
                    <Icon className="size-8" />
                </div>
                <div className="grid gap-2">
                    <h1 className="text-xl font-bold text-balance sm:text-2xl">
                        {content.title}
                    </h1>
                    <p className="text-sm text-pretty text-muted-foreground">
                        {content.body}
                    </p>
                </div>

                <dl className="grid w-full gap-3 rounded-lg bg-muted/60 p-4 text-sm sm:grid-cols-3">
                    <div className="grid gap-0.5">
                        <dt className="text-xs text-muted-foreground">
                            Nomor pendaftaran
                        </dt>
                        <dd className="font-mono font-semibold tracking-wide">
                            {application.reference}
                        </dd>
                    </div>
                    <div className="grid gap-0.5">
                        <dt className="text-xs text-muted-foreground">
                            Status
                        </dt>
                        <dd className="font-semibold">
                            {application.status_label}
                        </dd>
                    </div>
                    <div className="grid gap-0.5">
                        <dt className="text-xs text-muted-foreground">
                            Dikirim
                        </dt>
                        <dd className="font-semibold">
                            {formatDateTime(application.submitted_at)}
                        </dd>
                    </div>
                </dl>

                <a
                    href={whatsAppUrl(lpk.whatsapp, greeting)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex h-11 items-center gap-2 rounded-md bg-green-700 px-5 text-sm font-semibold text-white transition hover:bg-green-800 focus-visible:ring-[3px] focus-visible:ring-green-300 focus-visible:outline-none"
                >
                    <MessageCircle className="size-5" />
                    Hubungi Admin lewat WhatsApp
                </a>
            </section>

            <Collapsible className="rounded-xl border">
                <CollapsibleTrigger className="group flex w-full items-center justify-between gap-2 rounded-xl px-4 py-3 text-left font-semibold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                    Lihat data yang dikirim
                    <ChevronDown className="size-4 transition-transform group-data-[state=open]:rotate-180" />
                </CollapsibleTrigger>
                <CollapsibleContent className="px-4 pb-4">
                    <ApplicationSummary
                        data={application.data}
                        documents={documents}
                        options={options}
                        user={auth.user}
                    />
                </CollapsibleContent>
            </Collapsible>
        </div>
    );
}
