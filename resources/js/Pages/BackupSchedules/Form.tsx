import { useForm } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import ScopeForm, { type ScopeFormOptions } from '@/Components/Backups/ScopeForm';
import { cx } from '@/lib/format';
import type { Option } from '@/types';

interface EditableSchedule {
    id: number;
    name: string;
    backup_type: string;
    frequency: string;
    time: string;
    day_of_month: number | null;
    days_of_week: number[];
    storage_config_id: number | null;
    compression_types: string[];
    retention_days: number;
}

interface Props {
    backupTypes: Option[];
    frequencies: Option[];
    compressionTypes: Option[];
    storageConfigs: Option[];
    scopeForm: ScopeFormOptions;
    schedule?: EditableSchedule;
}

const WEEK_DAYS: [number, string][] = [
    [0, 'الأحد'],
    [1, 'الإثنين'],
    [2, 'الثلاثاء'],
    [3, 'الأربعاء'],
    [4, 'الخميس'],
    [5, 'الجمعة'],
    [6, 'السبت'],
];

/** Create and edit share this page; `schedule` is present when editing. */
export default function Form({ backupTypes, frequencies, compressionTypes, storageConfigs, scopeForm, schedule }: Props) {
    const editing = !!schedule;
    const form = useForm({
        name: schedule?.name ?? '',
        backup_type: schedule?.backup_type ?? 'full',
        frequency: schedule?.frequency ?? 'daily',
        time: schedule?.time ?? '02:00',
        day_of_month: (editing ? (schedule.day_of_month ?? '') : 1) as number | string,
        days_of_week: schedule?.days_of_week ?? ([] as number[]),
        storage_config_id: (schedule?.storage_config_id ?? '') as number | string,
        compression_types: schedule?.compression_types ?? ['zip'],
        retention_days: (schedule?.retention_days ?? 30) as number | string,
        ...scopeForm.initial,
    });
    const { data, errors } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(route('admin.backup-schedules.update', schedule.id));
        } else {
            form.post(route('admin.backup-schedules.store'));
        }
    };

    const toggleDay = (day: number, checked: boolean) => form.setData('days_of_week', checked ? [...data.days_of_week, day] : data.days_of_week.filter((d) => d !== day));
    const toggleCompression = (type: string, checked: boolean) =>
        form.setData('compression_types', checked ? [...data.compression_types, type] : data.compression_types.filter((t) => t !== type));

    const err = (field: string) => (errors as Record<string, string | undefined>)[field];
    const feedback = (field: string) => err(field) && <div className="invalid-feedback">{err(field)}</div>;

    return (
        <>
            <PageHeader
                title={editing ? `تعديل: ${schedule.name}` : 'إنشاء جدولة جديدة'}
                pageTitle={editing ? 'تعديل الجدولة' : 'إنشاء جدولة جديدة'}
                subtitle={editing ? 'تحديث إعدادات الجدولة' : 'جدولة نسخ احتياطي تلقائي'}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الجدولة', to: 'admin.backup-schedules.index' }, { label: editing ? 'تعديل' : 'إنشاء' }]}
                actions={
                    <AppLink to="admin.backup-schedules.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row g-4">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-calendar-schedule-line me-1 text-primary" /> بيانات الجدولة
                            </h6>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submit}>
                                <div className="mb-3">
                                    <label htmlFor="name" className="form-label">
                                        اسم الجدولة <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        className={cx('form-control', err('name') && 'is-invalid')}
                                        id="name"
                                        name="name"
                                        value={data.name}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        required
                                    />
                                    {feedback('name')}
                                </div>

                                <div className="row">
                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="backup_type" className="form-label">
                                            نوع النسخ <span className="text-danger">*</span>
                                        </label>
                                        <select
                                            className={cx('form-select', err('backup_type') && 'is-invalid')}
                                            id="backup_type"
                                            name="backup_type"
                                            value={data.backup_type}
                                            onChange={(e) => form.setData('backup_type', e.target.value)}
                                            required
                                        >
                                            {backupTypes.map((o) => (
                                                <option key={o.value} value={o.value}>
                                                    {o.label}
                                                </option>
                                            ))}
                                        </select>
                                        {feedback('backup_type')}
                                    </div>

                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="frequency" className="form-label">
                                            التكرار <span className="text-danger">*</span>
                                        </label>
                                        <select
                                            className={cx('form-select', err('frequency') && 'is-invalid')}
                                            id="frequency"
                                            name="frequency"
                                            value={data.frequency}
                                            onChange={(e) => form.setData('frequency', e.target.value)}
                                            required
                                        >
                                            {frequencies.map((o) => (
                                                <option key={o.value} value={o.value}>
                                                    {o.label}
                                                </option>
                                            ))}
                                        </select>
                                        {feedback('frequency')}
                                    </div>
                                </div>

                                <div className="row">
                                    <div className="col-md-6 mb-3">
                                        <label htmlFor="time" className="form-label">
                                            الوقت <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="time"
                                            className={cx('form-control', err('time') && 'is-invalid')}
                                            id="time"
                                            name="time"
                                            value={data.time}
                                            onChange={(e) => form.setData('time', e.target.value)}
                                            required
                                        />
                                        {feedback('time')}
                                    </div>

                                    <div className="col-md-6 mb-3" id="day_of_month_field" style={{ display: data.frequency === 'monthly' ? 'block' : 'none' }}>
                                        <label htmlFor="day_of_month" className="form-label">
                                            يوم الشهر
                                        </label>
                                        <input
                                            type="number"
                                            className={cx('form-control', err('day_of_month') && 'is-invalid')}
                                            id="day_of_month"
                                            name="day_of_month"
                                            value={data.day_of_month}
                                            onChange={(e) => form.setData('day_of_month', e.target.value)}
                                            min={1}
                                            max={31}
                                        />
                                        {feedback('day_of_month')}
                                    </div>
                                </div>

                                <div className="mb-3" id="days_of_week_field" style={{ display: data.frequency === 'weekly' ? 'block' : 'none' }}>
                                    <label className="form-label">أيام الأسبوع</label>
                                    <div className="d-flex gap-2 flex-wrap">
                                        {WEEK_DAYS.map(([day, label]) => (
                                            <div className="form-check" key={day}>
                                                <input
                                                    className="form-check-input"
                                                    type="checkbox"
                                                    value={day}
                                                    id={`day_${day}`}
                                                    checked={data.days_of_week.includes(day)}
                                                    onChange={(e) => toggleDay(day, e.target.checked)}
                                                />
                                                <label className="form-check-label" htmlFor={`day_${day}`}>
                                                    {label}
                                                </label>
                                            </div>
                                        ))}
                                    </div>
                                    {err('days_of_week') && <div className="text-danger small">{err('days_of_week')}</div>}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="storage_config_id" className="form-label">
                                        مكان التخزين <span className="text-danger">*</span>
                                    </label>
                                    <select
                                        className={cx('form-select', err('storage_config_id') && 'is-invalid')}
                                        id="storage_config_id"
                                        name="storage_config_id"
                                        value={data.storage_config_id}
                                        onChange={(e) => form.setData('storage_config_id', e.target.value)}
                                        required
                                    >
                                        <option value="">-- اختر مكان التخزين --</option>
                                        {storageConfigs.map((o) => (
                                            <option key={o.value} value={o.value}>
                                                {o.label}
                                            </option>
                                        ))}
                                    </select>
                                    {feedback('storage_config_id')}
                                </div>

                                <div className="mb-3">
                                    <label className="form-label">
                                        أنواع الضغط <span className="text-danger">*</span>
                                    </label>
                                    <div className="d-flex gap-2 flex-wrap">
                                        {compressionTypes.map((o) => (
                                            <div className="form-check" key={o.value}>
                                                <input
                                                    className={cx('form-check-input', err('compression_types') && 'is-invalid')}
                                                    type="checkbox"
                                                    value={o.value}
                                                    id={`comp_${o.value}`}
                                                    checked={data.compression_types.includes(String(o.value))}
                                                    onChange={(e) => toggleCompression(String(o.value), e.target.checked)}
                                                />
                                                <label className="form-check-label" htmlFor={`comp_${o.value}`}>
                                                    {o.label}
                                                </label>
                                            </div>
                                        ))}
                                    </div>
                                    {err('compression_types') && <div className="text-danger small">{err('compression_types')}</div>}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="retention_days" className="form-label">
                                        أيام الاحتفاظ <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        className={cx('form-control', err('retention_days') && 'is-invalid')}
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

                                <ScopeForm options={scopeForm} data={data} setData={(key, value) => form.setData(key, value as never)} />

                                <div className="d-flex gap-2 flex-wrap mt-3">
                                    <button type="submit" className="btn btn-primary btn-lg px-4" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> {editing ? 'تحديث' : 'حفظ'}
                                    </button>
                                    <AppLink to="admin.backup-schedules.index" className="btn btn-light border btn-lg px-4">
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
