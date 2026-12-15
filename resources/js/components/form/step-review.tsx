import { Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { nikWarnings } from '@/lib/nik';
import { privacy } from '@/routes';
import type {
    ApplicationFormData,
    DocumentSlot,
    FormErrors,
    FormOptions,
    User,
} from '@/types';
import ApplicationSummary from './application-summary';

export type Agreement = { declaration: boolean; consent: boolean };

type Props = {
    data: ApplicationFormData;
    documents: DocumentSlot[];
    options: FormOptions;
    user: User;
    errors: FormErrors;
    agreement: Agreement;
    onAgreementChange: (agreement: Agreement) => void;
    onEdit: (step: number) => void;
};

export default function StepReview({
    data,
    documents,
    options,
    user,
    errors,
    agreement,
    onAgreementChange,
    onEdit,
}: Props) {
    const warnings = nikWarnings(data.nik, data.birth_date, data.gender);

    return (
        <div className="grid gap-6">
            <p className="text-sm text-muted-foreground">
                Periksa kembali semua isianmu. Setelah dikirim, data{' '}
                <strong className="text-foreground">
                    tidak bisa diubah lagi
                </strong>
                .
            </p>

            {warnings.length > 0 && (
                <div className="flex gap-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                    <div className="grid gap-1">
                        {warnings.map((warning) => (
                            <p key={warning}>{warning}</p>
                        ))}
                    </div>
                </div>
            )}

            <ApplicationSummary
                data={data}
                documents={documents}
                options={options}
                user={user}
                onEdit={onEdit}
            />

            <fieldset className="grid gap-4 rounded-lg border p-4">
                <legend className="sr-only">Pernyataan dan persetujuan</legend>
                <div className="grid gap-1">
                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="declaration"
                            className="mt-0.5 size-5"
                            checked={agreement.declaration}
                            onCheckedChange={(checked) =>
                                onAgreementChange({
                                    ...agreement,
                                    declaration: checked === true,
                                })
                            }
                            aria-invalid={errors.declaration ? true : undefined}
                            aria-describedby={
                                errors.declaration
                                    ? 'declaration-error'
                                    : undefined
                            }
                        />
                        <Label
                            htmlFor="declaration"
                            className="leading-snug font-normal"
                        >
                            Saya menyatakan data dan berkas yang saya isi{' '}
                            <strong>benar</strong> dan dapat
                            dipertanggungjawabkan.
                        </Label>
                    </div>
                    <InputError
                        id="declaration-error"
                        className="pl-8"
                        message={errors.declaration}
                    />
                </div>
                <div className="grid gap-1">
                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="consent"
                            className="mt-0.5 size-5"
                            checked={agreement.consent}
                            onCheckedChange={(checked) =>
                                onAgreementChange({
                                    ...agreement,
                                    consent: checked === true,
                                })
                            }
                            aria-invalid={errors.consent ? true : undefined}
                            aria-describedby={
                                errors.consent ? 'consent-error' : undefined
                            }
                        />
                        <Label
                            htmlFor="consent"
                            className="block leading-snug font-normal"
                        >
                            Saya <strong>menyetujui</strong> data pribadi saya,
                            termasuk data kesehatan, diproses oleh LPK Saitama
                            untuk keperluan seleksi program ini sesuai{' '}
                            <Link
                                href={privacy()}
                                target="_blank"
                                className="font-medium underline underline-offset-2"
                            >
                                Kebijakan Privasi
                            </Link>
                            .
                        </Label>
                    </div>
                    <InputError
                        id="consent-error"
                        className="pl-8"
                        message={errors.consent}
                    />
                </div>
            </fieldset>
        </div>
    );
}
