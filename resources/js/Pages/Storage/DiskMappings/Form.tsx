import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import FileTypesField from '@/Components/Storage/FileTypesField';
import { cx } from '@/lib/format';

interface Mapping {
    id: number;
    disk_name: string;
    label: string;
    primary_storage_id: number;
    fallback_storage_ids: number[];
    file_types: string[];
    is_active: boolean;
}

interface Props {
    storages: { id: number; label: string }[];
    mapping?: Mapping;
}

export default function Form({ storages, mapping }: Props) {
    const form = useForm({
        disk_name: mapping?.disk_name ?? '',
        label: mapping?.label ?? '',
        primary_storage_id: mapping ? String(mapping.primary_storage_id) : '',
        fallback_storage_ids: mapping?.fallback_storage_ids ?? ([] as number[]),
        file_types: mapping?.file_types ?? ([] as string[]),
        is_active: mapping ? mapping.is_active : true,
    });
    const { data, setData, errors } = form;

    const toggleFallback = (id: number, checked: boolean) =>
        setData('fallback_storage_ids', checked ? [...data.fallback_storage_ids.filter((v) => v !== id), id] : data.fallback_storage_ids.filter((v) => v !== id));

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (mapping) form.put(route('admin.storage-disk-mappings.update', mapping.id));
        else form.post(route('admin.storage-disk-mappings.store'));
    };

    return (
        <>
            <PageHeader
                title={mapping ? `تعديل: ${mapping.label}` : 'إضافة ربط قرص'}
                pageTitle={mapping ? 'تعديل Disk Mapping' : 'إضافة Disk Mapping'}
                subtitle={mapping ? `تحديث ربط القرص «${mapping.disk_name}»` : 'ربط قرص Laravel بمكان تخزين سحابي'}
                breadcrumbs={[
                    { label: 'لوحة التحكم', to: 'admin.dashboard' },
                    { label: 'التخزين السحابي', to: 'admin.storage-disk-mappings.index' },
                    { label: mapping ? 'تعديل' : 'إضافة' },
                ]}
                actions={
                    <AppLink to="admin.storage-disk-mappings.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-links-line me-1 text-primary" /> بيانات الربط
                            </h6>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submit}>
                                <div className="mb-3">
                                    <label htmlFor="disk_name" className="form-label">
                                        Disk Name <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        className={cx('form-control', errors.disk_name && 'is-invalid')}
                                        id="disk_name"
                                        name="disk_name"
                                        value={data.disk_name}
                                        onChange={(e) => setData('disk_name', e.target.value)}
                                        required
                                        placeholder={mapping ? undefined : 'images, documents, videos, etc.'}
                                    />
                                    {!mapping && <small className="text-muted">مثال: images, documents, videos, attachments, avatars, library</small>}
                                    {errors.disk_name && <div className="invalid-feedback">{errors.disk_name}</div>}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="label" className="form-label">
                                        التسمية <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        className={cx('form-control', errors.label && 'is-invalid')}
                                        id="label"
                                        name="label"
                                        value={data.label}
                                        onChange={(e) => setData('label', e.target.value)}
                                        required
                                    />
                                    {errors.label && <div className="invalid-feedback">{errors.label}</div>}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="primary_storage_id" className="form-label">
                                        التخزين الأساسي <span className="text-danger">*</span>
                                    </label>
                                    <select
                                        className={cx('form-select', errors.primary_storage_id && 'is-invalid')}
                                        id="primary_storage_id"
                                        name="primary_storage_id"
                                        value={data.primary_storage_id}
                                        onChange={(e) => setData('primary_storage_id', e.target.value)}
                                        required
                                    >
                                        {!mapping && <option value="">اختر التخزين الأساسي</option>}
                                        {storages.map((storage) => (
                                            <option key={storage.id} value={String(storage.id)}>
                                                {storage.label}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.primary_storage_id && <div className="invalid-feedback">{errors.primary_storage_id}</div>}
                                </div>

                                <div className="mb-3">
                                    <label className="form-label">التخزين الاحتياطي (Fallback)</label>
                                    {storages.map((storage) => (
                                        <div className="form-check" key={storage.id}>
                                            <input
                                                className="form-check-input"
                                                type="checkbox"
                                                name="fallback_storage_ids[]"
                                                value={storage.id}
                                                id={`fallback_${storage.id}`}
                                                checked={data.fallback_storage_ids.includes(storage.id)}
                                                onChange={(e) => toggleFallback(storage.id, e.target.checked)}
                                            />
                                            <label className="form-check-label" htmlFor={`fallback_${storage.id}`}>
                                                {storage.label}
                                            </label>
                                        </div>
                                    ))}
                                </div>

                                <FileTypesField value={data.file_types} onChange={(v) => setData('file_types', v)} />

                                <div className="mb-3">
                                    <div className="form-check">
                                        <input
                                            className="form-check-input"
                                            type="checkbox"
                                            id="is_active"
                                            name="is_active"
                                            value="1"
                                            checked={data.is_active}
                                            onChange={(e) => setData('is_active', e.target.checked)}
                                        />
                                        <label className="form-check-label" htmlFor="is_active">
                                            نشط
                                        </label>
                                    </div>
                                </div>

                                <div className="d-flex gap-2 flex-wrap">
                                    <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> {mapping ? 'تحديث' : 'حفظ'}
                                    </button>
                                    <AppLink to="admin.storage-disk-mappings.index" className="btn btn-light border btn-lg px-4">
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
