import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';

interface Props {
    configs: { id: number; label: string }[];
    filters: { config_id: string; period: string; file_type: string };
    stats: { stored: string; uploaded: string; downloaded: string; cost: string } | null;
    budgetAlert: { message: string } | null;
}

export default function Analytics({ configs, filters, stats, budgetAlert }: Props) {
    const [values, setValues] = useState(filters);
    const [loading, setLoading] = useState(false);
    const [alertVisible, setAlertVisible] = useState(true);

    const set = (key: keyof Props['filters'], value: string) => setValues({ ...values, [key]: value });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('admin.storage.analytics'), values, {
            preserveScroll: true,
            onStart: () => setLoading(true),
            onFinish: () => {
                setLoading(false);
                setAlertVisible(true);
            },
        });
    };

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                title="تحليلات التخزين"
                subtitle="استهلاك التخزين والتكلفة حسب مكان التخزين"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'الإحصائيات' }]}
                actions={
                    <AppLink to="admin.storage.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> أماكن التخزين
                    </AppLink>
                }
            />

            {budgetAlert && alertVisible && (
                <div className="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                    <i className="ri-alarm-warning-line me-1" />
                    <strong>تنبيه!</strong> {budgetAlert.message}
                    <button type="button" className="btn-close" aria-label="إغلاق" onClick={() => setAlertVisible(false)} />
                </div>
            )}

            <div className="filter-panel mb-4">
                <div className="filter-panel__title">تصفية الإحصائيات</div>
                <div className="filter-panel__subtitle">اختر مكان التخزين والفترة ونوع الملف</div>
                <form onSubmit={submit} id="storageAnalyticsForm">
                    <div className="row g-2 g-md-3 align-items-end">
                        <div className="col-lg-4">
                            <label className="form-label fs-12 text-muted mb-1">مكان التخزين</label>
                            <select name="config_id" className="form-select" required value={values.config_id} onChange={(e) => set('config_id', e.target.value)}>
                                <option value="">اختر مكان التخزين</option>
                                {configs.map((c) => (
                                    <option key={c.id} value={String(c.id)}>
                                        {c.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="col-lg-3">
                            <label className="form-label fs-12 text-muted mb-1">الفترة</label>
                            <select name="period" className="form-select" value={values.period} onChange={(e) => set('period', e.target.value)}>
                                <option value="day">اليوم</option>
                                <option value="week">هذا الأسبوع</option>
                                <option value="month">هذا الشهر</option>
                                <option value="year">هذه السنة</option>
                            </select>
                        </div>
                        <div className="col-lg-3">
                            <label className="form-label fs-12 text-muted mb-1">نوع الملف</label>
                            <select name="file_type" className="form-select" value={values.file_type} onChange={(e) => set('file_type', e.target.value)}>
                                <option value="">الكل</option>
                                <option value="image">صور</option>
                                <option value="document">وثائق</option>
                                <option value="video">فيديو</option>
                            </select>
                        </div>
                        <div className="col-lg-2">
                            <button type="submit" className="btn btn-primary w-100" id="analyticsSubmitBtn" disabled={loading}>
                                {loading ? (
                                    <>
                                        <span className="spinner-border spinner-border-sm me-1" /> جاري التحميل...
                                    </>
                                ) : (
                                    <>
                                        <i className="ri-bar-chart-box-line me-1" /> عرض
                                    </>
                                )}
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {stats ? (
                <StatGrid
                    items={[
                        { variant: 'purple', icon: 'ri-database-2-line', label: 'إجمالي التخزين', value: stats.stored, hint: 'مساحة مستخدمة' },
                        { variant: 'green', icon: 'ri-upload-cloud-2-line', label: 'إجمالي الرفع', value: stats.uploaded, hint: 'بيانات مرفوعة' },
                        { variant: 'cyan', icon: 'ri-download-cloud-2-line', label: 'إجمالي التحميل', value: stats.downloaded, hint: 'بيانات محمّلة' },
                        { variant: 'orange', icon: 'ri-money-dollar-circle-line', label: 'إجمالي التكلفة', value: stats.cost, hint: 'تقدير التكلفة' },
                    ]}
                />
            ) : (
                <div className="card custom-card">
                    <div className="card-body">
                        <div className="empty-state py-5">
                            <div className="empty-state-icon">
                                <i className="ri-bar-chart-box-line" />
                            </div>
                            <h5 className="fw-bold mb-2">اختر مكان تخزين</h5>
                            <p className="text-muted mb-0">حدّد مكان التخزين والفترة لعرض الإحصائيات.</p>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
