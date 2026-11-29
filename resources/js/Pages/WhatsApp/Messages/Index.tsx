import { router } from '@inertiajs/react';
import { useState, type FormEvent, type MouseEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { Pagination } from '@/Components/ui/DataTable';
import { DirectionBadge, MessageStatusBadge } from '@/Components/WhatsApp/EvoParts';
import { formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

interface MessageRow {
    id: number;
    direction: string;
    wa_id: string | null;
    body: string;
    status: string;
    created_at: string | null;
}

type Filters = { search: string; direction: string; status: string; date_from: string; date_to: string };

interface Props {
    messages: Paginated<MessageRow>;
    stats: { total: number; inbound: number; outbound: number; failed: number; filtered: number };
    filters: Partial<Filters>;
}

export default function Index({ messages, stats, filters }: Props) {
    const [values, setValues] = useState<Filters>({
        search: filters.search ?? '',
        direction: filters.direction ?? '',
        status: filters.status ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });
    const [searching, setSearching] = useState(false);
    const set = (key: keyof Filters) => (e: { target: { value: string } }) => setValues({ ...values, [key]: e.target.value });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const query = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== ''));
        router.get(route('admin.whatsapp-messages.index'), query, {
            preserveState: true,
            preserveScroll: true,
            onStart: () => setSearching(true),
            onFinish: () => setSearching(false),
        });
    };

    const reset = (e: MouseEvent) => {
        e.preventDefault();
        setValues({ search: '', direction: '', status: '', date_from: '', date_to: '' });
        router.get(route('admin.whatsapp-messages.index'), {}, { preserveScroll: true });
    };

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب' }, { label: 'الرسائل' }]}
                title="رسائل WhatsApp"
                subtitle="عرض وإدارة الرسائل الواردة والصادرة"
                actions={
                    <div className="d-flex gap-3 flex-wrap">
                        <AppLink to="admin.whatsapp-settings.index" className="btn btn-link text-muted fw-bold text-decoration-none p-0">
                            <i className="ri-settings-3-line me-1 fs-18" /> الإعدادات
                        </AppLink>
                        <AppLink to="admin.whatsapp-messages.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                            <i className="ri-send-plane-line me-1 fs-18" /> إرسال رسالة
                        </AppLink>
                    </div>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-whatsapp-line', label: 'إجمالي الرسائل', value: stats.total, hint: formatNumber(stats.filtered) + ' حسب الفلاتر' },
                    { variant: 'cyan', icon: 'ri-inbox-line', label: 'واردة', value: stats.inbound, hint: 'inbound' },
                    { variant: 'green', icon: 'ri-send-plane-2-line', label: 'صادرة', value: stats.outbound, hint: 'outbound' },
                    { variant: 'orange', icon: 'ri-error-warning-line', label: 'فاشلة', value: stats.failed, hint: 'failed' },
                ]}
            />

            <div className="filter-panel">
                <div className="filter-panel__title">تصفية الرسائل</div>
                <div className="filter-panel__subtitle">ابحث أو فلتر حسب الاتجاه والحالة والتاريخ</div>
                <form onSubmit={submit} id="waMessagesFilterForm">
                    <div className="row g-2 g-md-3 align-items-end">
                        <div className="col-lg-3">
                            <label className="form-label fs-12 text-muted mb-1">بحث</label>
                            <div className="search-input-wrap">
                                <i className="ri-search-line" />
                                <input type="text" className="form-control" name="search" value={values.search} onChange={set('search')} placeholder="البحث..." />
                            </div>
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">الاتجاه</label>
                            <select className="form-select" name="direction" value={values.direction} onChange={set('direction')}>
                                <option value="">الكل</option>
                                <option value="inbound">واردة</option>
                                <option value="outbound">صادرة</option>
                            </select>
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">الحالة</label>
                            <select className="form-select" name="status" value={values.status} onChange={set('status')}>
                                <option value="">الكل</option>
                                <option value="queued">في الانتظار</option>
                                <option value="sent">مرسل</option>
                                <option value="delivered">مستلم</option>
                                <option value="read">مقروء</option>
                                <option value="failed">فشل</option>
                            </select>
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">من تاريخ</label>
                            <input type="date" className="form-control" name="date_from" value={values.date_from} onChange={set('date_from')} />
                        </div>
                        <div className="col-lg-2">
                            <label className="form-label fs-12 text-muted mb-1">إلى تاريخ</label>
                            <input type="date" className="form-control" name="date_to" value={values.date_to} onChange={set('date_to')} />
                        </div>
                        <div className="col-lg-1 d-flex gap-2">
                            <button type="submit" className="btn btn-primary flex-fill" id="waSearchBtn" disabled={searching}>
                                {searching ? <span className="spinner-border spinner-border-sm" /> : <i className="ri-search-2-line" />}
                            </button>
                            <a href={route('admin.whatsapp-messages.index')} className="btn btn-light border" title="مسح" onClick={reset}>
                                <i className="ri-refresh-line" />
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div className="card custom-card data-table-card">
                <div className="card-header d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">قائمة الرسائل</span>
                    <span className="table-count-badge">{formatNumber(stats.filtered)}</span>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table data-table mb-0">
                            <thead>
                                <tr>
                                    <th style={{ width: 50 }}>#</th>
                                    <th style={{ minWidth: 90 }}>الاتجاه</th>
                                    <th style={{ minWidth: 140 }}>المستقبل</th>
                                    <th style={{ minWidth: 200 }}>الرسالة</th>
                                    <th style={{ minWidth: 100 }}>الحالة</th>
                                    <th style={{ minWidth: 130 }}>التاريخ</th>
                                    <th style={{ minWidth: 80 }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {messages.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7}>
                                            <div className="empty-state">
                                                <div className="empty-state-icon">
                                                    <i className="ri-whatsapp-line" />
                                                </div>
                                                <h5 className="fw-bold mb-2">لا توجد رسائل</h5>
                                                <p className="text-muted mb-3">لم تُرسل أو تُستقبل أي رسائل بعد.</p>
                                                <AppLink to="admin.whatsapp-messages.create" className="btn btn-primary btn-sm">
                                                    <i className="ri-send-plane-line me-1" /> إرسال رسالة
                                                </AppLink>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    messages.data.map((message) => (
                                        <tr key={message.id}>
                                            <td className="text-muted fw-medium">{message.id}</td>
                                            <td>
                                                <DirectionBadge direction={message.direction} />
                                            </td>
                                            <td dir="ltr" className="text-primary">
                                                {message.wa_id ?? '—'}
                                            </td>
                                            <td>{message.body}</td>
                                            <td>
                                                <MessageStatusBadge status={message.status} />
                                            </td>
                                            <td>
                                                <span className="meta-text">
                                                    <i className="ri-time-line" /> {message.created_at}
                                                </span>
                                            </td>
                                            <td>
                                                <AppLink to="admin.whatsapp-messages.show" params={message.id} className="action-btn action-btn--view" title="عرض">
                                                    <i className="ri-eye-line" />
                                                </AppLink>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    {messages.last_page > 1 && (
                        <div className="card-footer border-top bg-transparent py-3">
                            <Pagination links={messages.links} />
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
