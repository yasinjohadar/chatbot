import { router } from '@inertiajs/react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import DataTable, { type Column } from '@/Components/ui/DataTable';
import { EmptyState, StatGrid } from '@/Components/ui/Cards';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import type { Paginated } from '@/types';

interface ScheduleRow {
    id: number;
    name: string;
    backup_type_label: string;
    frequency_label: string;
    time: string | null;
    is_active: boolean;
    next_run_at: string | null;
}

interface Props {
    schedules: Paginated<ScheduleRow>;
    stats: { total: number; active: number; inactive: number };
}

export default function Index({ schedules, stats }: Props) {
    const remove = useConfirmAction<ScheduleRow>();
    const post = (name: string, id: number) => router.post(route(name, id), {}, { preserveScroll: true });

    const columns: Column<ScheduleRow>[] = [
        { header: '#', width: 50, className: 'text-muted fw-medium', render: (s) => s.id },
        {
            header: 'الاسم',
            minWidth: 140,
            render: (s) => (
                <AppLink to="admin.backup-schedules.edit" params={s.id} className="fw-bold row-title-link text-decoration-none">
                    {s.name}
                </AppLink>
            ),
        },
        { header: 'النوع', minWidth: 100, render: (s) => <span className="badge-soft badge-soft-info">{s.backup_type_label}</span> },
        { header: 'التكرار', minWidth: 100, render: (s) => s.frequency_label },
        {
            header: 'الوقت',
            minWidth: 80,
            render: (s) => (
                <span className="meta-text">
                    <i className="ri-time-line" /> {s.time}
                </span>
            ),
        },
        {
            header: 'الحالة',
            minWidth: 90,
            render: (s) => (s.is_active ? <span className="badge-soft badge-soft-success">نشط</span> : <span className="badge-soft badge-soft-secondary">معطّل</span>),
        },
        { header: 'التشغيل التالي', minWidth: 130, render: (s) => <span className="meta-text">{s.next_run_at ?? '—'}</span> },
        {
            header: 'إجراءات',
            minWidth: 150,
            render: (s) => (
                <div className="action-btn-group">
                    <AppLink to="admin.backup-schedules.edit" params={s.id} className="action-btn action-btn--edit" title="تعديل">
                        <i className="ri-edit-line" />
                    </AppLink>
                    <form
                        className="d-inline"
                        onSubmit={(e) => {
                            e.preventDefault();
                            post('admin.backup-schedules.execute', s.id);
                        }}
                    >
                        <button type="submit" className="action-btn action-btn--view" title="تشغيل الآن">
                            <i className="ri-play-line" />
                        </button>
                    </form>
                    <form
                        className="d-inline"
                        onSubmit={(e) => {
                            e.preventDefault();
                            post('admin.backup-schedules.toggle-active', s.id);
                        }}
                    >
                        <button type="submit" className={`action-btn ${s.is_active ? 'action-btn--delete' : 'action-btn--edit'}`} title={s.is_active ? 'تعطيل' : 'تفعيل'}>
                            <i className={`ri-${s.is_active ? 'pause' : 'play'}-circle-line`} />
                        </button>
                    </form>
                    <button type="button" className="action-btn action-btn--delete" title="حذف" onClick={() => remove.open(s)}>
                        <i className="ri-delete-bin-line" />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <>
            <PageHeader
                title="جدولة النسخ الاحتياطية"
                pageTitle="جدولة النسخ"
                subtitle="جدولة نسخ تلقائية دورية"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'النسخ الاحتياطي' }, { label: 'الجدولة' }]}
                actions={
                    <div className="d-flex gap-3 flex-wrap">
                        <AppLink to="admin.backups.index" className="btn btn-link text-muted fw-bold text-decoration-none p-0">
                            <i className="ri-database-2-line me-1 fs-18" /> النسخ
                        </AppLink>
                        <AppLink to="admin.backup-schedules.create" className="btn btn-link text-primary fw-bold text-decoration-none p-0">
                            <i className="ri-add-circle-line me-1 fs-18" /> جدولة جديدة
                        </AppLink>
                    </div>
                }
            />

            <StatGrid
                items={[
                    { variant: 'purple', icon: 'ri-calendar-schedule-line', label: 'إجمالي الجدولات', value: stats.total, hint: 'مجدولة' },
                    { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'نشطة', value: stats.active, hint: 'تعمل تلقائياً' },
                    { variant: 'orange', icon: 'ri-pause-circle-line', label: 'معطّلة', value: stats.inactive, hint: 'متوقفة' },
                    { variant: 'cyan', icon: 'ri-time-line', label: 'الجدولات', value: stats.total, hint: 'في النظام' },
                ]}
            />

            <DataTable
                title="قائمة الجدولات"
                rows={schedules}
                columns={columns}
                rowKey={(s) => s.id}
                numbered={false}
                empty={
                    <EmptyState
                        icon="ri-calendar-schedule-line"
                        title="لا توجد جدولات"
                        text="أنشئ جدولة نسخ تلقائية."
                        action={
                            <AppLink to="admin.backup-schedules.create" className="btn btn-primary btn-sm">
                                <i className="ri-add-line me-1" /> جدولة جديدة
                            </AppLink>
                        }
                    />
                }
            />

            <Modal show={!!remove.target} onHide={remove.close} centered className="modal-user-action" id="deleteScheduleModal">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        remove.run('delete', route('admin.backup-schedules.destroy', remove.target!.id));
                    }}
                >
                    <div className="modal-header">
                        <h5 className="modal-title visually-hidden">حذف الجدولة</h5>
                        <button type="button" className="btn-close ms-auto" aria-label="إغلاق" onClick={remove.close} />
                    </div>
                    <Modal.Body className="text-center">
                        <div className="action-modal-icon action-modal-icon--danger" aria-hidden="true">
                            <i className="ri-delete-bin-7-line" />
                        </div>
                        <h4 className="mb-2 fw-bold text-danger">تأكيد حذف الجدولة</h4>
                        <p className="action-modal-user mb-2" id="deleteScheduleName">
                            {remove.target?.name}
                        </p>
                        <p className="text-muted mb-0 px-md-4">لا يمكن التراجع عن هذا الإجراء.</p>
                    </Modal.Body>
                    <Modal.Footer className="justify-content-center flex-wrap">
                        <button type="button" className="btn btn-light btn-lg px-4" onClick={remove.close}>
                            <i className="ri-close-line me-1" /> إلغاء
                        </button>
                        <button type="submit" className="btn btn-danger btn-lg px-4" disabled={remove.processing}>
                            <i className="ri-delete-bin-line me-1" /> نعم، احذف
                        </button>
                    </Modal.Footer>
                </form>
            </Modal>
        </>
    );
}
