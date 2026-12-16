import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Mail, MessageCircle, TriangleAlert } from 'lucide-react';
import DeleteApplicantPanel from '@/components/admin/delete-applicant-panel';
import DocumentGallery from '@/components/admin/document-gallery';
import ReferralPanel from '@/components/admin/referral-panel';
import SelectionPanel from '@/components/admin/selection-panel';
import StatusBadge from '@/components/admin/status-badge';
import StatusHistory from '@/components/admin/status-history';
import StatusPanel from '@/components/admin/status-panel';
import ApplicationSummary from '@/components/form/application-summary';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/date';
import { formatPhone } from '@/lib/phone';
import {
    index as applicationsIndex,
    show as applicationShow,
} from '@/routes/dashboard/applications';
import type { AdminApplicationDetail } from '@/types';

export default function ApplicationShow({
    application,
    applicant,
    documents,
    options,
    warnings,
    transitions,
    logs,
    referrals,
    selection,
    schedules,
}: AdminApplicationDetail) {
    return (
        <>
            <Head title={applicant.name} />

            <div className="grid gap-5 p-4 md:p-6">
                <div>
                    <Button
                        variant="ghost"
                        size="sm"
                        className="-ml-2 text-muted-foreground"
                        asChild
                    >
                        <Link href={applicationsIndex()}>
                            <ArrowLeft />
                            Semua pendaftar
                        </Link>
                    </Button>
                </div>

                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div className="grid gap-1.5">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight break-words">
                                {applicant.name}
                            </h1>
                            <StatusBadge
                                status={application.status}
                                label={application.status_label}
                            />
                        </div>
                        <p className="flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted-foreground">
                            <span className="font-mono">
                                {application.reference}
                            </span>
                            <span>
                                {application.submitted_at
                                    ? `Dikirim ${formatDateTime(application.submitted_at)}`
                                    : `Mulai mengisi ${formatDateTime(application.created_at)}`}
                            </span>
                            {application.age !== null && (
                                <span>{application.age} tahun</span>
                            )}
                        </p>
                        <p className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                            <a
                                href={`mailto:${applicant.email}`}
                                className="inline-flex items-center gap-1.5 hover:underline"
                            >
                                <Mail className="size-4 text-muted-foreground" />
                                {applicant.email}
                            </a>
                            {applicant.phone && (
                                <span className="inline-flex items-center gap-1.5 tabular-nums">
                                    <MessageCircle className="size-4 text-muted-foreground" />
                                    {formatPhone(applicant.phone)}
                                </span>
                            )}
                        </p>
                    </div>

                    {applicant.whatsapp_url && (
                        <Button
                            asChild
                            className="bg-green-700 text-white hover:bg-green-800 dark:bg-green-700 dark:text-white dark:hover:bg-green-600"
                        >
                            <a
                                href={applicant.whatsapp_url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <MessageCircle />
                                Chat WhatsApp
                            </a>
                        </Button>
                    )}
                </header>

                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="grid min-w-0 gap-4">
                        {warnings.length > 0 && (
                            <div
                                role="note"
                                className="flex gap-3 rounded-lg border border-sun-500/60 bg-sun-100/60 p-4 text-sm dark:bg-sun-400/10"
                            >
                                <TriangleAlert
                                    className="mt-0.5 size-4 shrink-0 text-navy-800 dark:text-sun-400"
                                    aria-hidden
                                />
                                <div className="grid gap-1">
                                    <p className="font-semibold">Perlu dicek</p>
                                    <ul className="list-disc pl-4">
                                        {warnings.map((warning) => (
                                            <li key={warning}>{warning}</li>
                                        ))}
                                    </ul>
                                    <p className="text-xs text-muted-foreground">
                                        Hanya peringatan otomatis, bukan alasan
                                        menolak. Cocokkan dengan berkas KTP.
                                    </p>
                                </div>
                            </div>
                        )}

                        <DocumentGallery documents={documents} />

                        <ApplicationSummary
                            data={application.data}
                            documents={documents}
                            options={options}
                            user={applicant}
                            showDocuments={false}
                            highlightYes
                        />
                    </div>

                    <aside className="grid gap-4 lg:sticky lg:top-4">
                        <StatusPanel
                            application={application}
                            transitions={transitions}
                            whatsappUrl={applicant.whatsapp_url}
                            schedules={schedules}
                            currentSchedule={selection}
                        />
                        {selection && (
                            <SelectionPanel
                                applicationId={application.id}
                                current={selection}
                                schedules={schedules}
                                canChange={application.status === 'selection'}
                            />
                        )}
                        <ReferralPanel
                            applicationId={application.id}
                            current={options.referral}
                            referrals={referrals}
                        />
                        <StatusHistory logs={logs} />
                        <DeleteApplicantPanel
                            application={application}
                            name={applicant.name}
                            documentCount={
                                documents.filter((slot) => slot.file !== null)
                                    .length
                            }
                        />
                    </aside>
                </div>
            </div>
        </>
    );
}

ApplicationShow.layout = (props: AdminApplicationDetail) => ({
    breadcrumbs: [
        { title: 'Pendaftar', href: applicationsIndex() },
        {
            title: props.applicant.name,
            href: applicationShow(props.application.id),
        },
    ],
});
