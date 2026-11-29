import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import ScopeForm, { type ScopeFormOptions } from '@/Components/Backups/ScopeForm';
import { cx } from '@/lib/format';
import type { Option } from '@/types';

interface Props {
    backupTypes: Option[];
    compressionTypes: Option[];
    storageConfigs: Option[];
    defaultName: string;
    scopeForm: ScopeFormOptions;
}

export default function Create({ backupTypes, compressionTypes, storageConfigs, defaultName, scopeForm }: Props) {
    const form = useForm({
        name: defaultName,
        backup_type: 'database',
        compression_type: 'zip',
        storage_config_id: '',
        retention_days: '30' as string | number,
        ...scopeForm.initial,
    });
    const { data, errors } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('admin.backups.store'));
    };

    const invalid = (field: string) => cx('form-control', errors[field as keyof typeof errors] && 'is-invalid');
    const invalidSelect = (field: string) => cx('form-select', errors[field as keyof typeof errors] && 'is-invalid');
    const feedback = (field: keyof typeof errors) => errors[field] && <div className="invalid-feedback">{errors[field]}</div>;

    return (
        <>
            <PageHeader
                title="إنشاء نسخة احتياطية"
                subtitle="نسخ يدوي فوري لقاعدة البيانات أو الملفات"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'النسخ الاحتياطي', to: 'admin.backups.index' }, { label: 'إنشاء' }]}
                actions={
                    <AppLink to="admin.backups.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-database-2-line me-1 text-primary" /> بيانات النسخة
                            </h6>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submit}>
                                <div className="mb-3">
                                    <label htmlFor="name" className="form-label">
                                        اسم النسخة <span className="text-danger">*</span>
                                    </label>
                                    <input type="text" className={invalid('name')} id="name" name="name" value={data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                                    {feedback('name')}
                                </div>

                                <div className="row">
                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="backup_type" className="form-label">
                                            نوع النسخ <span className="text-danger">*</span>
                                        </label>
                                        <select className={invalidSelect('backup_type')} id="backup_type" name="backup_type" value={data.backup_type} onChange={(e) => form.setData('backup_type', e.target.value)} required>
                                            {backupTypes.map((o) => (
                                                <option key={o.value} value={o.value}>
                                                    {o.label}
                                                </option>
                                            ))}
                                        </select>
                                        {feedback('backup_type')}
                                    </div>

                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="compression_type" className="form-label">
                                            نوع الضغط <span className="text-danger">*</span>
                                        </label>
                                        <select
                                            className={invalidSelect('compression_type')}
                                            id="compression_type"
                                            name="compression_type"
                                            value={data.compression_type}
                                            onChange={(e) => form.setData('compression_type', e.target.value)}
                                            required
                                        >
                                            {compressionTypes.map((o) => (
                                                <option key={o.value} value={o.value}>
                                                    {o.label}
                                                </option>
                                            ))}
                                        </select>
                                        {feedback('compression_type')}
                                    </div>
                                </div>

                                <div className="row">
                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="storage_config_id" className="form-label">
                                            مكان التخزين <span className="text-danger">*</span>
                                        </label>
                                        <select
                                            className={invalidSelect('storage_config_id')}
                                            id="storage_config_id"
                                            name="storage_config_id"
                                            value={data.storage_config_id}
                                            onChange={(e) => form.setData('storage_config_id', e.target.value)}
                                            required
                                        >
                                            <option value="">اختر مكان التخزين</option>
                                            {storageConfigs.map((o) => (
                                                <option key={o.value} value={o.value}>
                                                    {o.label}
                                                </option>
                                            ))}
                                        </select>
                                        {feedback('storage_config_id')}
                                        {storageConfigs.length === 0 && (
                                            <small className="text-danger">
                                                لا توجد أماكن تخزين نشطة. يرجى <AppLink to="admin.storage.create">إضافة مكان تخزين</AppLink> أولاً.
                                            </small>
                                        )}
                                    </div>

                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="retention_days" className="form-label">
                                            أيام الاحتفاظ <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="number"
                                            className={invalid('retention_days')}
                                            id="retention_days"
                                            name="retention_days"
                                            value={data.retention_days}
                                            onChange={(e) => form.setData('retention_days', e.target.value)}
                                            min={1}
                                            max={365}
                                            required
                                        />
                                        {feedback('retention_days')}
                                    </div>
                                </div>

                                <ScopeForm options={scopeForm} data={data} setData={(key, value) => form.setData(key, value as never)} />

                                <div className="d-flex gap-2 flex-wrap">
                                    <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> إنشاء النسخة
                                    </button>
                                    <AppLink to="admin.backups.index" className="btn btn-light border btn-lg px-4">
                                        إلغاء
                                    </AppLink>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

