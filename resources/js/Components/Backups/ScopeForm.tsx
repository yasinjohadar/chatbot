import type { Option } from '@/types';

/** Fields posted by the scope form (read by BackupScopeResolver::fromRequest). */
export interface ScopeData {
    scope_preset: string;
    scope_database: boolean;
    scope_disks: string[];
    scope_file_paths_text: string;
    scope_config_enabled: boolean;
    scope_config_files: string[];
    scope_include_env: boolean;
}

/** Props built by BackupScopeResolver::formOptions(). */
export interface ScopeFormOptions {
    presets: Option[];
    diskMappings: { disk_name: string; storage_name: string | null }[];
    configFiles: string[];
    initial: ScopeData;
}

interface Props {
    options: ScopeFormOptions;
    data: ScopeData;
    setData: <K extends keyof ScopeData>(key: K, value: ScopeData[K]) => void;
}

/** Simple, stable id for a config file path (Blade used md5()). */
const fileId = (file: string) => `cfg_${file.replace(/[^a-zA-Z0-9]/g, '_')}`;

/** "محتوى النسخة" card (was backups/partials/scope-form.blade.php). */
export default function ScopeForm({ options, data, setData }: Props) {
    const toggleIn = (key: 'scope_disks' | 'scope_config_files', value: string, checked: boolean) =>
        setData(key, checked ? [...data[key], value] : data[key].filter((v) => v !== value));

    return (
        <div className="card border mb-4">
            <div className="card-header bg-light py-2">
                <h6 className="mb-0 fw-bold">محتوى النسخة</h6>
            </div>
            <div className="card-body">
                <div className="mb-3">
                    <label className="form-label fw-semibold">قالب سريع</label>
                    <select name="scope_preset" id="scope_preset" className="form-select" value={data.scope_preset} onChange={(e) => setData('scope_preset', e.target.value)}>
                        {options.presets.map((p) => (
                            <option key={p.value} value={p.value}>
                                {p.label}
                            </option>
                        ))}
                    </select>
                </div>

                <div id="scope-custom-fields" style={{ display: data.scope_preset === 'custom' ? undefined : 'none' }}>
                    <div className="form-check mb-2">
                        <input
                            className="form-check-input"
                            type="checkbox"
                            id="scope_database"
                            checked={data.scope_database}
                            onChange={(e) => setData('scope_database', e.target.checked)}
                        />
                        <label className="form-check-label" htmlFor="scope_database">
                            قاعدة البيانات
                        </label>
                    </div>

                    <div className="mb-3 ps-3 border-start">
                        <label className="form-label fw-semibold">الملفات</label>
                        {options.diskMappings.length > 0 && (
                            <>
                                <p className="text-muted small mb-2">أقراص التخزين المربوطة:</p>
                                {options.diskMappings.map((mapping) => (
                                    <div className="form-check" key={mapping.disk_name}>
                                        <input
                                            className="form-check-input"
                                            type="checkbox"
                                            value={mapping.disk_name}
                                            id={`disk_${mapping.disk_name}`}
                                            checked={data.scope_disks.includes(mapping.disk_name)}
                                            onChange={(e) => toggleIn('scope_disks', mapping.disk_name, e.target.checked)}
                                        />
                                        <label className="form-check-label" htmlFor={`disk_${mapping.disk_name}`}>
                                            {mapping.disk_name}
                                            {mapping.storage_name && (
                                                <>
                                                    {' '}
                                                    <small className="text-muted">({mapping.storage_name})</small>
                                                </>
                                            )}
                                        </label>
                                    </div>
                                ))}
                            </>
                        )}
                        <label className="form-label mt-2 small">مسارات إضافية (سطر لكل مسار)</label>
                        <textarea
                            name="scope_file_paths_text"
                            className="form-control form-control-sm"
                            rows={2}
                            placeholder="storage/app/public"
                            value={data.scope_file_paths_text}
                            onChange={(e) => setData('scope_file_paths_text', e.target.value)}
                        />
                    </div>

                    <div className="mb-2 ps-3 border-start">
                        <div className="form-check mb-2">
                            <input
                                className="form-check-input"
                                type="checkbox"
                                id="scope_config_enabled"
                                checked={data.scope_config_enabled}
                                onChange={(e) => setData('scope_config_enabled', e.target.checked)}
                            />
                            <label className="form-check-label" htmlFor="scope_config_enabled">
                                ملفات الإعدادات
                            </label>
                        </div>
                        {options.configFiles.map((file) => (
                            <div className="form-check" key={file}>
                                <input
                                    className="form-check-input"
                                    type="checkbox"
                                    value={file}
                                    id={fileId(file)}
                                    checked={data.scope_config_files.includes(file)}
                                    onChange={(e) => toggleIn('scope_config_files', file, e.target.checked)}
                                />
                                <label className="form-check-label" htmlFor={fileId(file)}>
                                    {file}
                                </label>
                            </div>
                        ))}
                        <div className="form-check mt-2">
                            <input
                                className="form-check-input"
                                type="checkbox"
                                id="scope_include_env"
                                checked={data.scope_include_env}
                                onChange={(e) => setData('scope_include_env', e.target.checked)}
                            />
                            <label className="form-check-label text-warning" htmlFor="scope_include_env">
                                تضمين ملف .env (حساس)
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
