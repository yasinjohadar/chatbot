import PageHeader from '@/Components/ui/PageHeader';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import FilterPanel, { SearchFilter, SelectFilter } from '@/Components/ui/FilterPanel';
import ConfirmModal from '@/Components/ui/ConfirmModal';
import Avatar from '@/Components/ui/Avatar';
import AppLink from '@/Components/ui/AppLink';
import { EmptyState, StatGrid } from '@/Components/ui/Cards';
import { useFilters } from '@/hooks/useFilters';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import type { Paginated } from '@/types';

interface ChatRow {
    id: number;
    title: string;
    chat_jid: string;
    phone: string | null;
    is_group: boolean;
    awaiting_human: boolean;
    paused: boolean;
    paused_reason: 'staff' | 'handoff' | 'manual' | null;
    paused_until: string | null;
    handoff_reason: string | null;
    handoff_at: string | null;
    last_message: string | null;
    last_from_bot: boolean;
    last_message_at: string | null;
}

interface Props {
    chats: Paginated<ChatRow>;
    filters: { filter: string; query: string };
    stats: { handoff: number; paused: number; total: number };
}

const REASON: Record<string, { label: string; cls: string; icon: string }> = {
    handoff: { label: 'ينتظر موظفاً', cls: 'badge-soft-warning', icon: 'ri-customer-service-2-line' },
    staff: { label: 'ردّ الموظف من الهاتف', cls: 'badge-soft-info', icon: 'ri-smartphone-line' },
    manual: { label: 'موقوف يدوياً', cls: 'badge-soft-secondary', icon: 'ri-pause-circle-line' },
};

const dash = <span className="text-muted fs-12">—</span>;

export default function Chats({ chats, filters, stats }: Props) {
    const { values, set, reset } = useFilters('admin.whatsapp-chats.index', { filter: filters.filter ?? 'paused', query: filters.query ?? '' });
    const resume = useConfirmAction<ChatRow>();

    const columns: Column<ChatRow>[] = [
        {
            header: 'المحادثة',
            minWidth: 220,
            render: (c, i) => (
                <div className="d-flex align-items-center gap-2">
                    <Avatar name={c.title} alt={i % 2 === 1} />
                    <div>
                        <span className="fw-bold d-block">{c.title}</span>
                        <span className="text-muted fs-11" dir="ltr">
                            {c.is_group ? <><i className="ri-group-line me-1" />مجموعة</> : c.phone ?? 'رقم مخفي'}
                        </span>
                    </div>
                </div>
            ),
        },
        {
            header: 'الحالة',
            minWidth: 170,
            render: (c) => {
                const r = c.paused_reason ? REASON[c.paused_reason] : null;
                return r ? (
                    <div>
                        <span className={`badge-soft ${r.cls}`}>
                            <i className={`${r.icon} me-1`} />
                            {r.label}
                        </span>
                        {c.paused && c.paused_until && <span className="d-block text-muted fs-11 mt-1">يعود المجيب {c.paused_until}</span>}
                    </div>
                ) : (
                    <span className="badge-soft badge-soft-success">
                        <i className="ri-robot-2-line me-1" />
                        المجيب يعمل
                    </span>
                );
            },
        },
        {
            header: 'سبب التحويل',
            minWidth: 200,
            render: (c) =>
                c.handoff_reason ? (
                    <div>
                        <span className="d-block">{c.handoff_reason}</span>
                        <span className="text-muted fs-11">{c.handoff_at}</span>
                    </div>
                ) : (
                    dash
                ),
        },
        {
            header: 'آخر رسالة',
            minWidth: 240,
            render: (c) =>
                c.last_message ? (
                    <div>
                        <span className="d-block text-truncate" style={{ maxWidth: 320 }}>
                            {c.last_from_bot && <i className="ri-robot-2-line text-primary me-1" />}
                            {c.last_message}
                        </span>
                        <span className="meta-text">
                            <i className="ri-time-line" /> {c.last_message_at}
                        </span>
                    </div>
                ) : (
                    dash
                ),
        },
        {
            header: 'إجراء',
            minWidth: 130,
            render: (c) => (
                <div className="action-btn-group">
                    <AppLink to="admin.whatsapp-chats.inbox" params={{ chat: c.id }} className="action-btn action-btn--edit" title="فتح في صندوق المحادثات">
                        <i className="ri-chat-3-line" />
                    </AppLink>
                    {c.phone && (
                        <a className="action-btn" title="فتح في واتساب" href={`https://wa.me/${c.phone}`} target="_blank" rel="noopener">
                            <i className="ri-whatsapp-line" />
                        </a>
                    )}
                    {(c.paused || c.awaiting_human) && (
                        <button type="button" className="action-btn" title={c.paused ? 'إعادة تفعيل المجيب' : 'إنهاء الانتظار'} onClick={() => resume.open(c)}>
                            <i className="ri-play-circle-line" />
                        </button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="المحادثات المحوّلة"
                subtitle="المحادثات التي ينتظر فيها العميل موظفاً، أو توقف فيها المجيب الآلي بعد رد الفريق من الهاتف"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب' }, { label: 'المحادثات المحوّلة' }]}
            />

            <StatGrid
                items={[
                    { variant: 'orange', icon: 'ri-customer-service-2-line', label: 'تنتظر موظفاً', value: stats.handoff, hint: 'طلب العميل التحدث مع الفريق', col: 'col-sm-6 col-xl-4' },
                    { variant: 'cyan', icon: 'ri-pause-circle-line', label: 'المجيب متوقف', value: stats.paused, hint: 'رد من الفريق أو إيقاف يدوي', col: 'col-sm-6 col-xl-4' },
                    { variant: 'purple', icon: 'ri-chat-3-line', label: 'كل المحادثات', value: stats.total, hint: 'خاصة ومجموعات', col: 'col-sm-6 col-xl-4' },
                ]}
            />

            <FilterPanel title="تصفية المحادثات" subtitle="ابحث بالاسم أو الرقم" onReset={reset}>
                <SearchFilter value={values.query} onChange={(v) => set('query', v, true)} placeholder="الاسم أو الرقم..." />
                <SelectFilter
                    label="العرض"
                    allLabel="كل المحادثات"
                    value={values.filter === 'all' ? '' : values.filter}
                    onChange={(v) => set('filter', v || 'all')}
                    options={[
                        { value: 'handoff', label: 'تنتظر موظفاً' },
                        { value: 'paused', label: 'المنتظرة والمتوقفة' },
                    ]}
                />
            </FilterPanel>

            <DataTable
                title="قائمة المحادثات"
                rows={chats}
                columns={columns}
                rowKey={(c) => c.id}
                empty={<EmptyState icon="ri-chat-check-line" title="لا توجد محادثات" text="لا توجد محادثات متوقفة أو تنتظر موظفاً حالياً." />}
            />

            <ConfirmModal
                show={!!resume.target}
                onHide={resume.close}
                onConfirm={() => resume.run('post', route('admin.whatsapp-chats.resume', resume.target!.id))}
                processing={resume.processing}
                variant="success"
                icon="ri-play-circle-line"
                title="إعادة تفعيل المجيب الآلي"
                message="سيعود المجيب للرد على الرسائل الجديدة في هذه المحادثة."
                subject={resume.target?.title}
                avatarInitial={resume.target?.title.charAt(0).toUpperCase()}
                confirmText="نعم، أعد التفعيل"
            />
        </>
    );
}
