import { Head, router, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Send } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import AutosaveIndicator from '@/components/form/autosave-indicator';
import StepDocuments from '@/components/form/step-documents';
import StepPersonal from '@/components/form/step-personal';
import StepPhysical from '@/components/form/step-physical';
import type { SetField } from '@/components/form/step-props';
import StepReview from '@/components/form/step-review';
import type { Agreement } from '@/components/form/step-review';
import Stepper from '@/components/form/stepper';
import WaitingRoom from '@/components/form/waiting-room';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { readPending, useAutosave } from '@/hooks/use-autosave';
import {
    fieldsForStep,
    firstStepWithError,
    LAST_STEP,
    pick,
    STEPS,
} from '@/lib/application-form';
import { form } from '@/routes';
import {
    draft as draftRoute,
    step as stepRoute,
    submit as submitRoute,
} from '@/routes/form';
import type {
    ApplicationFormData,
    ApplicationProps,
    DocumentSlot,
    FormErrors,
    FormOptions,
    SelectionSchedule,
} from '@/types';

type Props = {
    application: ApplicationProps;
    documents: DocumentSlot[];
    options: FormOptions;
    selection: SelectionSchedule | null;
};

export default function FormIndex(props: Props) {
    if (props.application.status !== 'draft') {
        return (
            <>
                <Head title="Status Pendaftaran" />
                <WaitingRoom {...props} />
            </>
        );
    }

    return (
        <>
            <Head title="Formulir Pendaftaran" />
            <FormWizard {...props} />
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

/** Fokus & gulir ke field error pertama setelah "Lanjut"/"Kirim" gagal. */
function focusFirstError() {
    window.requestAnimationFrame(() => {
        const target = document.querySelector<HTMLElement>(
            '#application-form [aria-invalid="true"]',
        );
        const focusable =
            target?.getAttribute('role') === 'radiogroup'
                ? target.querySelector<HTMLElement>('input')
                : target;

        focusable?.focus({ preventScroll: true });
        target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
}

function FormWizard({ application, documents, options }: Props) {
    const { auth } = usePage().props;
    const storageKey = `pg:draft:${auth.user.id}`;

    // Perubahan yang belum sempat terkirim pada kunjungan sebelumnya.
    const [restored] = useState(() =>
        readPending(storageKey, application.updated_at),
    );
    const [data, setData] = useState<ApplicationFormData>(() => ({
        ...application.data,
        ...restored,
    }));
    const [docs, setDocs] = useState<DocumentSlot[]>(documents);
    // Nama wilayah: dari server, ditambah pilihan baru di langkah 1.
    const [regionNames, setRegionNames] = useState(options.regionNames);
    const [errors, setErrors] = useState<FormErrors>({});
    const [step, setStep] = useState(application.current_step);
    const [processing, setProcessing] = useState(false);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [agreement, setAgreement] = useState<Agreement>({
        declaration: false,
        consent: false,
    });

    const autosave = useAutosave({
        url: draftRoute.url(),
        storageKey,
        onRejected: (rejected) =>
            setErrors((previous) => ({ ...previous, ...rejected })),
        // Sudah dikirim dari perangkat lain: muat ulang untuk ke ruang tunggu.
        onLocked: () => router.reload(),
    });
    const { queue, flush, pendingValues } = autosave;

    // Kirim ulang perubahan yang tertinggal dari kunjungan sebelumnya.
    useEffect(() => {
        if (Object.keys(restored).length > 0) {
            queue(restored);
        }
    }, [restored, queue]);

    // Props dari server berubah (setelah "Lanjut" atau sinkron dari perangkat
    // lain): pakai data server, lalu timpa dengan perubahan yang belum terkirim.
    const syncedAt = useRef(application.updated_at);

    useEffect(() => {
        if (syncedAt.current === application.updated_at) {
            return;
        }

        syncedAt.current = application.updated_at;
        setData({ ...application.data, ...pendingValues() });
    }, [application.updated_at, application.data, pendingValues]);

    // Status berkas terbaru dari server (setelah reload/sinkron perangkat lain).
    useEffect(() => {
        setDocs(documents);
    }, [documents]);

    useEffect(() => {
        setRegionNames((previous) => ({
            ...previous,
            ...options.regionNames,
        }));
    }, [options.regionNames]);

    const formOptions = { ...options, regionNames };

    // Kembali ke tab ini: simpan dulu, lalu ambil data terbaru dari server.
    useEffect(() => {
        const onVisible = () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            void flush().finally(() =>
                router.reload({ only: ['application', 'documents'] }),
            );
        };

        document.addEventListener('visibilitychange', onVisible);

        return () =>
            document.removeEventListener('visibilitychange', onVisible);
    }, [flush]);

    const setField: SetField = (field, value) => {
        setData((previous) => ({ ...previous, [field]: value }));
        setErrors((previous) => {
            if (!previous[field]) {
                return previous;
            }

            const next = { ...previous };
            delete next[field];

            return next;
        });
        queue({ [field]: value });
    };

    const goTo = (target: number) => {
        void flush();
        setStep(target);
        window.scrollTo({ top: 0 });
    };

    const submitStep = async () => {
        setProcessing(true);
        await flush();

        router.post(stepRoute.url({ step }), pick(data, fieldsForStep(step)), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setErrors({});
                goTo(step + 1);
            },
            onError: (stepErrors) => {
                setErrors(stepErrors);
                focusFirstError();
            },
            onFinish: () => setProcessing(false),
        });
    };

    const submitApplication = async () => {
        setProcessing(true);
        await flush();

        router.post(submitRoute.url(), agreement, {
            preserveScroll: true,
            onSuccess: () => autosave.reset(),
            onError: (submitErrors) => {
                setConfirmOpen(false);
                setErrors(submitErrors);

                const target = firstStepWithError(submitErrors);

                if (target !== step) {
                    setStep(target);
                }

                focusFirstError();
            },
            onFinish: () => setProcessing(false),
        });
    };

    const updateDocument = (slot: DocumentSlot) => {
        setDocs((previous) =>
            previous.map((item) => (item.type === slot.type ? slot : item)),
        );
        setErrors((previous) => ({ ...previous, documents: undefined }));
    };

    const current = STEPS[step - 1];
    const documentsComplete = docs.every((document) => document.file);

    return (
        <div className="mx-auto grid w-full max-w-2xl gap-6 p-4 sm:p-6">
            <header className="grid gap-4">
                <Stepper
                    step={step}
                    reached={application.current_step}
                    onSelect={goTo}
                />
                <div className="grid gap-1">
                    <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                        Langkah {step} dari {LAST_STEP}
                    </p>
                    <h1 className="text-xl font-bold sm:text-2xl">
                        {current.title}
                    </h1>
                    <AutosaveIndicator
                        status={autosave.status}
                        savedAt={autosave.savedAt}
                    />
                </div>
            </header>

            <form
                id="application-form"
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();

                    if (step !== LAST_STEP) {
                        void submitStep();
                    } else if (agreement.declaration && agreement.consent) {
                        setConfirmOpen(true);
                    } else {
                        setErrors((previous) => ({
                            ...previous,
                            declaration: agreement.declaration
                                ? undefined
                                : 'Centang pernyataan bahwa data yang kamu isi benar.',
                            consent: agreement.consent
                                ? undefined
                                : 'Centang persetujuan pemrosesan data pribadi.',
                        }));
                        focusFirstError();
                    }
                }}
                className="grid gap-6"
            >
                {step === 1 && (
                    <StepPersonal
                        data={data}
                        setField={setField}
                        errors={errors}
                        options={formOptions}
                        onRegionName={(code, name) =>
                            setRegionNames((previous) =>
                                previous[code] === name
                                    ? previous
                                    : { ...previous, [code]: name },
                            )
                        }
                    />
                )}
                {step === 2 && (
                    <StepPhysical
                        data={data}
                        setField={setField}
                        errors={errors}
                        options={formOptions}
                    />
                )}
                {step === 3 && (
                    <StepDocuments
                        documents={docs}
                        onChange={updateDocument}
                        onLocked={() => router.reload()}
                        error={errors.documents}
                        bpjsNumber={data.bpjs_number}
                        onBpjsNumberChange={(value) =>
                            setField('bpjs_number', value)
                        }
                        bpjsError={errors.bpjs_number}
                    />
                )}
                {step === LAST_STEP && (
                    <StepReview
                        data={data}
                        documents={docs}
                        options={formOptions}
                        user={auth.user}
                        errors={errors}
                        agreement={agreement}
                        onAgreementChange={(next) => {
                            setAgreement(next);
                            setErrors((previous) => ({
                                ...previous,
                                declaration: undefined,
                                consent: undefined,
                            }));
                        }}
                        onEdit={goTo}
                    />
                )}

                {/* Menempel di bawah layar HP supaya tombol selalu terjangkau. */}
                <div className="sticky bottom-0 -mx-4 flex items-center gap-3 border-t bg-background/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                    {step > 1 && (
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11"
                            onClick={() => goTo(step - 1)}
                        >
                            <ArrowLeft />
                            Kembali
                        </Button>
                    )}
                    <Button
                        type="submit"
                        className="ml-auto h-11 flex-1 sm:flex-none"
                        disabled={
                            processing || (step === 3 && !documentsComplete)
                        }
                    >
                        {processing && <Spinner />}
                        {step === LAST_STEP ? (
                            <>
                                Kirim Pendaftaran
                                <Send />
                            </>
                        ) : (
                            <>
                                Simpan & Lanjut
                                <ArrowRight />
                            </>
                        )}
                    </Button>
                </div>
            </form>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Kirim pendaftaran sekarang?</DialogTitle>
                        <DialogDescription>
                            Setelah dikirim, data dan berkas tidak bisa diubah
                            lagi. Pastikan semuanya sudah benar.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="outline" className="h-11">
                                Periksa lagi
                            </Button>
                        </DialogClose>
                        <Button
                            className="h-11"
                            disabled={processing}
                            onClick={() => void submitApplication()}
                        >
                            {processing && <Spinner />}
                            Ya, kirim
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
