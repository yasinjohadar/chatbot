import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { cx } from '@/lib/format';
import type { Option } from '@/types';

interface Settings {
    storage_driver_mode: string;
    storage_fallback_disk: string;
    storage_default_cloud_disk: string;
    storage_sync_queue: string;
    storage_sync_retries: number;
    storage_sync_backoff_seconds: number;
    storage_max_upload_size_mb: number;
    storage_retention_days: number;
    storage_media_presigned_urls: boolean;
    storage_deduplication_enabled: boolean;
    storage_auto_generate_thumbnails: boolean;
    storage_auto_optimize_images: boolean;
    storage_virus_scan_enabled: boolean;
    storage_log_uploads: boolean;
}

interface Props {
    settings: Settings;
    driverModes: Option[];
}

const SWITCHES: [keyof Settings, string][] = [
    ['storage_media_presigned_urls', 'روابط موقّعة للملفات الخاصة على S3'],
    ['storage_deduplication_enabled', 'منع تكرار الملفات (checksum)'],
    ['storage_auto_generate_thumbnails', 'توليد مصغّرات تلقائياً'],
    ['storage_auto_optimize_images', 'تحسين الصور تلقائياً'],
    ['storage_virus_scan_enabled', 'فحص فيروسات (يتطلب إعداد مزود)'],
    ['storage_log_uploads', 'تسجيل عمليات الرفع'],
];

export default function StorageSettings({ settings, driverModes }: Props) {
    const form = useForm({
        storage_driver_mode: settings.storage_driver_mode,
        storage_fallback_disk: settings.storage_fallback_disk ?? '',
        storage_default_cloud_disk: settings.storage_default_cloud_disk ?? '',
        storage_sync_queue: settings.storage_sync_queue ?? '',
        storage_sync_retries: String(settings.storage_sync_retries),
        storage_sync_backoff_seconds: String(settings.storage_sync_backoff_seconds),
        storage_max_upload_size_mb: String(settings.storage_max_upload_size_mb),
        storage_retention_days: String(settings.storage_retention_days),
        storage_media_presigned_urls: !!settings.storage_media_presigned_urls,
        storage_deduplication_enabled: !!settings.storage_deduplication_enabled,
        storage_auto_generate_thumbnails: !!settings.storage_auto_generate_thumbnails,
        storage_auto_optimize_images: !!settings.storage_auto_optimize_images,
        storage_virus_scan_enabled: !!settings.storage_virus_scan_enabled,
        storage_log_uploads: !!settings.storage_log_uploads,
    });
    const { data, setData, errors } = form;
    type Key = keyof typeof data;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(route('admin.settings.storage.update'), { preserveScroll: true });
    };

    const input = (name: Key, label: string, col: string, extra: { type?: string; min?: number; max?: number; placeholder?: string } = {}) => (
        <div className={col}>
            <label className="form-label fw-semibold">{label}</label>
            <input
                type={extra.type ?? 'text'}
                name={name}
                className={cx('form-control form-input-enhanced', errors[name] && 'is-invalid')}
                min={extra.min}
                max={extra.max}
                placeholder={extra.placeholder}
                value={String(data[name] ?? '')}
                onChange={(e) => setData(name, e.target.value)}
            />
            {errors[name] && <div className="invalid-feedback d-block">{errors[name]}</div>}
        </div>
    );

    return (
        <>
            <div className="admin-toast-container" id="adminToastContainer" />

            <PageHeader
                title="إعدادات التخزين"
                subtitle="وضع السحابة، المزامنة، والرفع — من لوحة التحكم"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'التخزين السحابي' }, { label: 'إعدادات التخزين' }]}
                actions={
                    <AppLink to="admin.storage.index" className="btn btn-light border btn-wave">
                        <i className="ri-hard-drive-3-line me-1" /> أماكن التخزين
                    </AppLink>
                }
            />

            <form onSubmit={submit}>
                <div className="row g-4">
                    <div className="col-lg-8">
                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-cloud-line me-1 text-primary" /> وضع التخزين
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="mb-3">
                                    <label className="form-label fw-semibold">وضع التخزين</label>
                                    <select
                                        name="storage_driver_mode"
                                        className={cx('form-select form-input-enhanced', errors.storage_driver_mode && 'is-invalid')}
                                        value={data.storage_driver_mode}
                                        onChange={(e) => setData('storage_driver_mode', e.target.value)}
                                    >
                                        {driverModes.map((mode) => (
                                            <option key={mode.value} value={mode.value}>
                                                {mode.label}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.storage_driver_mode && <div className="invalid-feedback d-block">{errors.storage_driver_mode}</div>}
                                    <small className="text-muted fs-12 d-block mt-2">الافتراضي الموصى به: سحابة أولاً مع fallback محلي عند عدم توفر السحابة.</small>
                                </div>
                                <div className="row g-3">
                                    {input('storage_fallback_disk', 'القرص المحلي الاحتياطي', 'col-md-6')}
                                    {input('storage_default_cloud_disk', 'قرص سحابي افتراضي (اختياري)', 'col-md-6', { placeholder: 'images' })}
                                </div>
                            </div>
                        </div>

                        <div className="card custom-card form-card mb-4">
                            <div className="card-header">
                                <h6 className="mb-0 fw-semibold fs-15">
                                    <i className="ri-refresh-line me-1 text-primary" /> المزامنة والرفع
                                </h6>
                            </div>
                            <div className="card-body">
                                <div className="row g-3 mb-3">
                                    {input('storage_sync_queue', 'طابور المزامنة', 'col-md-4')}
                                    {input('storage_sync_retries', 'إعادات المحاولة', 'col-md-4', { type: 'number', min: 0, max: 10 })}
                                    {input('storage_sync_backoff_seconds', 'تأخير backoff (ثانية)', 'col-md-4', { type: 'number', min: 5, max: 600 })}
                                </div>
                                <div className="row g-3 mb-3">
                                    {input('storage_max_upload_size_mb', 'أقصى حجم رفع (MB)', 'col-md-6', { type: 'number', min: 1, max: 5000 })}
                                    {input('storage_retention_days', 'أيام الاحتفاظ (حذف ناعم)', 'col-md-6', { type: 'number', min: 1, max: 365 })}
                                </div>
                                {SWITCHES.map(([name, label], i) => (
                                    <div key={name} className={cx('form-check form-switch', i < SWITCHES.length - 1 && 'mb-2')}>
                                        <input
                                            className="form-check-input"
                                            type="checkbox"
                                            name={name}
                                            id={name}
                                            value="1"
                                            checked={!!data[name as Key]}
                                            onChange={(e) => setData(name as Key, e.target.checked)}
                                        />
                                        <label className="form-check-label" htmlFor={name}>
                                            {label}
                                        </label>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                            <i className="ri-save-line me-1" /> حفظ الإعدادات
                        </button>
                    </div>

                    <div className="col-lg-4">
                        <div className="card custom-card form-card border-info">
                            <div className="card-body">
                                <h6 className="mb-3 fw-bold">
                                    <i className="ri-information-line me-1 text-info" /> روابط سريعة
                                </h6>
                                <ul className="list-unstyled mb-0 fs-13">
                                    <li className="mb-2">
                                        <AppLink to="admin.storage.index" className="text-decoration-none">
                                            <i className="ri-hard-drive-3-line me-1" /> أماكن التخزين
                                        </AppLink>
                                    </li>
                                    <li className="mb-2">
                                        <AppLink to="admin.storage-disk-mappings.index" className="text-decoration-none">
                                            <i className="ri-links-line me-1" /> ربط الأقراص
                                        </AppLink>
                                    </li>
                                    <li className="mb-2">
                                        <AppLink to="admin.storage-migration.index" className="text-decoration-none">
                                            <i className="ri-upload-cloud-2-line me-1" /> ترحيل للسحابة
                                        </AppLink>
                                    </li>
                                    <li>
                                        <AppLink to="admin.storage.analytics" className="text-decoration-none">
                                            <i className="ri-bar-chart-box-line me-1" /> الإحصائيات
                                        </AppLink>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </>
    );
}
