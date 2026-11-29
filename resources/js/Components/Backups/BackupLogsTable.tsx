import type { RefObject } from 'react';

export interface BackupLog {
    id: number;
    level: string;
    level_label: string;
    message: string;
    created_at: string;
}

const levelColor = (level: string) => (level === 'error' ? 'danger' : level === 'warning' ? 'warning' : 'info');

/** Time / level / message table used by the backup details page (operations + restore report). */
export default function BackupLogsTable({ logs, tbodyRef, tbodyId }: { logs: BackupLog[]; tbodyRef?: RefObject<HTMLTableSectionElement | null>; tbodyId?: string }) {
    return (
        <table className="table table-sm">
            <thead>
                <tr>
                    <th>الوقت</th>
                    <th>المستوى</th>
                    <th>الرسالة</th>
                </tr>
            </thead>
            <tbody id={tbodyId} ref={tbodyRef}>
                {logs.map((log) => (
                    <tr key={log.id} data-log-id={log.id}>
                        <td>{log.created_at}</td>
                        <td>
                            <span className={`badge bg-${levelColor(log.level)}`}>{log.level_label}</span>
                        </td>
                        <td>{log.message}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}
