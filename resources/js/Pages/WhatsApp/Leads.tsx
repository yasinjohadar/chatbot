import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import FilterPanel, { SearchFilter, SelectFilter } from '@/Components/ui/FilterPanel';
import { EmptyState, StatGrid } from '@/Components/ui/Cards';
import { useFilters } from '@/hooks/useFilters';
import type { Paginated } from '@/types';

type Status = 'new' | 'contacted' | 'enrolled' | 'not_interested';

interface LeadRow {
    id: number;
    chat_id: number;
    name: string | null;
    phone: string | null;
    interest: string | null;
    summary: string | null;
    status: Status;
    notes: string | null;
    follow_up_sent_at: string | null;
    last_message_at: string | null;
    created_at: string | null;
}

interface Props {
    leads: Paginated<LeadRow>;
    filters: { status: string; interest: string; q: string };
    counts: Partial<Record<Status, number>>;
    interests: string[];
}

const STATUSES: Record<Status, { label: string; cls: string }> = {
    new: { label: 'جديد', cls: 'badge-soft-primary' },
    contacted: { label: 'تم التواصل', cls: 'badge-soft-info' },
    enrolled: { label: 'سجّل', cls: 'badge-soft-success' },
    not_interested: { label: 'غير مهتم', cls: 'badge-soft-secondary' },
};

const date = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString() : '—');

function NotesModal({ lead, onHide }: { lead: LeadRow; onHide: () => void }) {
    const form = useForm({ notes: lead.notes ?? '' });
    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(route('admin.whatsapp-leads.update', lead.id), { preserveScroll: true, onSuccess: onHide });
    };

    return (
        <Modal show onHide={onHide} aria-labelledby="notes-title">
            <form onSubmit={submit}>
                <Modal.Header closeButton closeLabel="إغلاق">
                    <Modal.Title as="h5" id="notes-title">
                        ملاحظات: {lead.name || lead.phone}
                    </Modal.Title>
                </Modal.Header>
                <Modal.Body>
                    {lead.summary && <p className="text-muted fs-13">{lead.summary}</p>}
                    <label htmlFor="lead-notes" className="form-label">
                        ملاحظات الفريق
                    </label>
                    <textarea id="lead-notes" className="form-control" rows={5} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                    {form.errors.notes && <div className="text-danger small mt-1">{form.errors.notes}</div>}
                </Modal.Body>
                <Modal.Footer>
                    <button type="button" className="btn btn-light border" onClick={onHide}>
                        إلغاء
                    </button>
                    <button type="submit" className="btn btn-primary" disabled={form.processing}>
                        حفظ
                    </button>
                </Modal.Footer>
            </form>
        </Modal>
    );
}

export default function Leads({ leads, filters, counts, interests }: Props) {
    const { values, set, reset } = useFilters('admin.whatsapp-leads.index', { status: filters.status ?? '', interest: filters.interest ?? '', q: filters.q ?? '' });
    const [editing, setEditing] = useState<LeadRow | null>(null);

    const setStatus = (lead: LeadRow, status: Status) => router.patch(route('admin.whatsapp-leads.update', lead.id), { status }, { preserveScroll: true });
    const exportUrl = route('admin.whatsapp-leads.export', Object.fromEntries(Object.entries(values).filter(([, v]) => v !== '')));

    const columns: Column<LeadRow>[] = [
        {
            header: 'العميل',
            minWidth: 180,
            render: (l) => (
                <>
                    <span className="fw-bold d-block">{l.name || '—'}</span>
                    <span className="text-muted fs-12" dir="ltr">
                        {l.phone ?? ''}
                    </span>
                </>
            ),
        },
        {
            header: 'الاهتمام',
            minWidth: 220,
            render: (l) => (
                <>
                    <span className="fw-medium d-block">{l.interest || '—'}</span>
                    {l.summary && <span className="text-muted fs-12">{l.summary}</span>}
                </>
            ),
        },
        {
            header: 'الحالة',
            minWidth: 140,
            render: (l) => (
                <select className="form-select form-select-sm" aria-label="الحالة" value={l.status} onChange={(e) => setStatus(l, e.target.value as Status)}>
                    {(Object.keys(STATUSES) as Status[]).map((s) => (
                        <option key={s} value={s}>
                            {STATUSES[s].label}
                        </option>
                    ))}
                </select>
            ),
        },
        {
            header: 'المتابعة',
            render: (l) => (l.follow_up_sent_at ? <span className="badge-soft badge-soft-success">أُرسلت {date(l.follow_up_sent_at)}</span> : <span className="text-muted fs-12">—</span>),
        },
        { header: 'آخر رسالة', className: 'fs-12 text-muted', render: (l) => date(l.last_message_at) },
        {
            header: '',
            width: 170,
            render: (l) => (
                <div className="d-flex gap-1">
                    <button type="button" className="btn btn-sm btn-light border" onClick={() => setEditing(l)} title="ملاحظات">
                        <i className="ri-sticky-note-line" />
                        {l.notes ? ' ملاحظات' : ''}
                    </button>
                    <AppLink to="admin.whatsapp-chats.inbox" params={{ chat: l.chat_id }} className="btn btn-sm btn-light border">
                        المحادثة
                    </AppLink>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب' }, { label: 'العملاء المحتملون' }]}
                title="العملاء المحتملون"
                subtitle="من أبدى اهتماماً فعلياً في المحادثات الخاصة، يسجّلهم البوت تلقائياً"
                actions={
                    <a href={exportUrl} className="btn btn-light border">
                        <i className="ri-download-2-line me-1" /> تصدير CSV
                    </a>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-user-add-line', label: 'جديد', value: counts.new ?? 0 },
                    { variant: 'cyan', icon: 'ri-phone-line', label: 'تم التواصل', value: counts.contacted ?? 0 },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'سجّل', value: counts.enrolled ?? 0 },
                    { variant: 'orange', icon: 'ri-user-unfollow-line', label: 'غير مهتم', value: counts.not_interested ?? 0 },
                ]}
            />

            <FilterPanel title="تصفية" subtitle="ابحث بالاسم أو الرقم أو الملخص" onReset={reset}>
                <SearchFilter value={values.q} onChange={(v) => set('q', v, true)} placeholder="الاسم أو الرقم..." />
                <SelectFilter
                    label="الحالة"
                    value={values.status}
                    onChange={(v) => set('status', v)}
                    allLabel="كل الحالات"
                    options={(Object.keys(STATUSES) as Status[]).map((s) => ({ value: s, label: STATUSES[s].label }))}
                />
                <SelectFilter label="الاهتمام" value={values.interest} onChange={(v) => set('interest', v)} allLabel="كل الاهتمامات" options={interests.map((i) => ({ value: i, label: i }))} />
            </FilterPanel>

            <DataTable
                title="القائمة"
                rows={leads}
                columns={columns}
                rowKey={(l) => l.id}
                numbered={false}
                empty={<EmptyState icon="ri-user-search-line" title="لا يوجد عملاء محتملون بعد" text="يسجّل البوت من يُبدي اهتماماً بالتسجيل أو بخدماتكم في المحادثات الخاصة." />}
            />

            {editing && <NotesModal lead={editing} onHide={() => setEditing(null)} />}
        </>
    );
}
