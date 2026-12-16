import StatusBadge from '@/components/admin/status-badge';
import { formatDateTime } from '@/lib/date';
import type { StatusLog } from '@/types';

/** Riwayat status dari application_status_logs, terbaru di atas. */
export default function StatusHistory({ logs }: { logs: StatusLog[] }) {
    return (
        <section className="rounded-lg border p-4">
            <h2 className="mb-3 font-semibold">Riwayat status</h2>

            {logs.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Belum ada perubahan status.
                </p>
            ) : (
                <ol className="grid gap-4 border-l pl-4">
                    {logs.map((log) => (
                        <li
                            key={log.id}
                            className="relative grid gap-1 text-sm"
                        >
                            <span
                                aria-hidden
                                className="absolute top-1.5 -left-[1.3rem] size-2.5 rounded-full border-2 border-background bg-muted-foreground"
                            />
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <StatusBadge
                                    status={log.to}
                                    label={log.to_label}
                                />
                                {log.from_label && (
                                    <span className="text-xs text-muted-foreground">
                                        {log.from_label === log.to_label
                                            ? 'jadwal diganti'
                                            : `dari ${log.from_label}`}
                                    </span>
                                )}
                            </div>
                            {log.selection && (
                                <p className="font-medium">{log.selection}</p>
                            )}
                            <p className="text-xs text-muted-foreground">
                                {formatDateTime(log.at)} ·{' '}
                                {log.by_participant
                                    ? 'oleh peserta'
                                    : log.by
                                      ? `oleh ${log.by}`
                                      : 'oleh admin (akun sudah dihapus)'}
                            </p>
                            {log.note && (
                                <p className="rounded-md bg-muted px-2.5 py-1.5 break-words whitespace-pre-line">
                                    {log.note}
                                </p>
                            )}
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}
