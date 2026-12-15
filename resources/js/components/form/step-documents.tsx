import { CircleCheck, CircleDashed, FileText, Upload } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import type { DocumentSlot } from '@/types';

type Props = {
    documents: DocumentSlot[];
    error?: string;
};

/**
 * Daftar 5 berkas wajib. Upload dibangun di Fase 4
 * (docs/teknis/modul/04-berkas.md); untuk sekarang hanya menampilkan status.
 */
export default function StepDocuments({ documents, error }: Props) {
    const uploaded = documents.filter((document) => document.file).length;

    return (
        <div className="grid gap-4">
            <p className="text-sm text-muted-foreground">
                Foto atau scan berkas asli, format JPG, PNG, atau PDF.{' '}
                <span className="font-medium text-foreground">
                    {uploaded} dari {documents.length} berkas sudah diupload.
                </span>
            </p>

            <ul className="grid gap-3">
                {documents.map((document) => (
                    <li
                        key={document.type}
                        className="flex items-center gap-3 rounded-lg border p-4"
                    >
                        {document.file ? (
                            <CircleCheck className="size-6 shrink-0 text-green-700 dark:text-green-400" />
                        ) : (
                            <CircleDashed className="size-6 shrink-0 text-muted-foreground" />
                        )}
                        <div className="grid min-w-0 flex-1 gap-0.5">
                            <p className="font-medium">{document.label}</p>
                            {document.file ? (
                                <p className="flex items-center gap-1 truncate text-xs text-muted-foreground">
                                    <FileText className="size-3.5 shrink-0" />
                                    {document.file.name}
                                </p>
                            ) : (
                                <p className="text-xs text-muted-foreground">
                                    {document.hint}
                                </p>
                            )}
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled
                            title="Upload berkas segera tersedia"
                        >
                            <Upload />
                            Upload
                        </Button>
                    </li>
                ))}
            </ul>

            <p className="rounded-lg bg-muted/60 p-3 text-sm text-muted-foreground">
                Fitur upload berkas sedang disiapkan. Isianmu di langkah
                sebelumnya sudah tersimpan.
            </p>
            <InputError id="documents-error" message={error} />
        </div>
    );
}
