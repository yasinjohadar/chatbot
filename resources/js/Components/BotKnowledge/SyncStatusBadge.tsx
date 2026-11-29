const MAP: Record<string, [string, string]> = {
    ready: ['جاهز', 'success'],
    syncing: ['مزامنة...', 'warning'],
    pending: ['بالانتظار', 'warning'],
    failed: ['فشل', 'danger'],
    idle: ['خامل', 'secondary'],
};

/** Knowledge-source sync status as a soft badge. */
export function SyncStatusBadge({ status }: { status: string }) {
    const [label, variant] = MAP[status] ?? [status, 'secondary'];

    return <span className={`badge-soft badge-soft-${variant}`}>{label}</span>;
}
