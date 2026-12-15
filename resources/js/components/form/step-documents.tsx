import { Info } from 'lucide-react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import type { DocumentSlot } from '@/types';
import DocumentUploader from './document-uploader';
import { describedBy, Field } from './fields';

type Props = {
    documents: DocumentSlot[];
    onChange: (slot: DocumentSlot) => void;
    onLocked: () => void;
    error?: string;
    bpjsNumber: string;
    onBpjsNumberChange: (value: string) => void;
    bpjsError?: string;
};

/**
 * Langkah 3: lima berkas wajib, masing-masing diupload langsung saat dipilih.
 * Kartu BPJS juga meminta nomor kartunya (K-31).
 */
export default function StepDocuments({
    documents,
    onChange,
    onLocked,
    error,
    bpjsNumber,
    onBpjsNumberChange,
    bpjsError,
}: Props) {
    const uploaded = documents.filter((document) => document.file).length;

    return (
        <div className="grid gap-4">
            <div className="grid gap-2 text-sm">
                <p className="text-muted-foreground">
                    Foto atau scan berkas <strong>asli</strong>. Berkas
                    tersimpan otomatis begitu dipilih.
                </p>
                <p className="font-medium" aria-live="polite">
                    {uploaded} dari {documents.length} berkas sudah diupload.
                </p>
            </div>

            <ul className="grid gap-3">
                {documents.map((document) => (
                    <DocumentUploader
                        key={document.type}
                        slot={document}
                        onChange={onChange}
                        onLocked={onLocked}
                    >
                        {document.type === 'bpjs' && (
                            <Field
                                id="bpjs_number"
                                label="Nomor kartu BPJS Kesehatan"
                                error={bpjsError}
                                hint={`13 digit, tertera di kartu atau aplikasi Mobile JKN. ${bpjsNumber.length}/13`}
                                className="border-t pt-3"
                            >
                                <Input
                                    id="bpjs_number"
                                    name="bpjs_number"
                                    className="h-11 font-mono tracking-wider"
                                    inputMode="numeric"
                                    autoComplete="off"
                                    placeholder="000xxxxxxxxxx"
                                    value={bpjsNumber}
                                    onChange={(event) =>
                                        onBpjsNumberChange(
                                            event.target.value
                                                .replace(/\D/g, '')
                                                .slice(0, 13),
                                        )
                                    }
                                    {...describedBy(
                                        'bpjs_number',
                                        bpjsError,
                                        true,
                                    )}
                                />
                            </Field>
                        )}
                    </DocumentUploader>
                ))}
            </ul>

            <div className="flex gap-2 rounded-lg bg-muted/60 p-3 text-xs text-muted-foreground">
                <Info className="mt-px size-4 shrink-0" />
                <p>
                    Tips foto: letakkan berkas di permukaan datar dengan cahaya
                    cukup, seluruh sisi masuk bingkai, tidak silau, dan tulisan
                    terbaca jelas.
                </p>
            </div>
            <InputError id="documents-error" message={error} />
        </div>
    );
}
