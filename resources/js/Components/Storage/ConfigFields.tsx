import { Fragment } from 'react';

/** Provider credential fields (was the `configTemplates` map in app-storage/create|edit.blade.php). */

export type ConfigValue = string | boolean;
export type ConfigValues = Record<string, ConfigValue>;

interface FieldDef {
    key: string;
    label: string;
    type?: 'text' | 'password' | 'number' | 'select' | 'checkbox';
    required?: boolean;
    default?: string | boolean;
    placeholder?: string;
    options?: [string, string][];
    id?: string;
}

const s3Keys: FieldDef[] = [
    { key: 'access_key_id', label: 'Access Key ID', required: true },
    { key: 'secret_access_key', label: 'Secret Access Key', type: 'password', required: true },
    { key: 'bucket', label: 'Bucket', required: true },
];

export const DRIVER_FIELDS: Record<string, FieldDef[]> = {
    local: [{ key: 'path', label: 'المسار (اختياري)', default: 'public' }],
    s3: [
        ...s3Keys,
        { key: 'region', label: 'Region', default: 'us-east-1' },
        { key: 'endpoint', label: 'Endpoint (لـ S3-compatible)', placeholder: 'https://s3.region.amazonaws.com' },
        { key: 'use_path_style', label: 'Use Path Style Endpoint', type: 'checkbox', id: 'use_path_style' },
    ],
    digitalocean: [
        ...s3Keys,
        {
            key: 'region',
            label: 'Region',
            type: 'select',
            options: [
                ['nyc3', 'NYC3'],
                ['nyc1', 'NYC1'],
                ['sfo3', 'SFO3'],
                ['sgp1', 'SGP1'],
                ['sfo2', 'SFO2'],
                ['ams3', 'AMS3'],
            ],
        },
    ],
    wasabi: [
        ...s3Keys,
        {
            key: 'region',
            label: 'Region',
            type: 'select',
            options: [
                ['us-east-1', 'US East 1'],
                ['us-west-1', 'US West 1'],
                ['eu-central-1', 'EU Central 1'],
                ['ap-northeast-1', 'AP Northeast 1'],
            ],
        },
    ],
    backblaze: [...s3Keys, { key: 'region', label: 'Region', default: 'us-west-000', placeholder: 'us-west-000' }],
    cloudflare_r2: [{ key: 'account_id', label: 'Account ID', required: true, placeholder: 'Account ID من Cloudflare' }, ...s3Keys],
    google_drive: [
        { key: 'client_id', label: 'Client ID', required: true },
        { key: 'client_secret', label: 'Client Secret', type: 'password', required: true },
        { key: 'refresh_token', label: 'Refresh Token', required: true },
        { key: 'folder_id', label: 'Folder ID (اختياري)', placeholder: 'ID المجلد في Google Drive' },
    ],
    bunny: [
        { key: 'storage_zone', label: 'Storage Zone Name', required: true, placeholder: 'اسم Storage Zone من Bunny' },
        { key: 'api_key', label: 'API Key (FTP Password)', type: 'password', required: true, placeholder: 'API Key أو FTP Password' },
        {
            key: 'region',
            label: 'Region',
            type: 'select',
            options: [
                ['de', 'DE (Germany)'],
                ['uk', 'UK (United Kingdom)'],
                ['ny', 'NY (New York)'],
                ['la', 'LA (Los Angeles)'],
                ['sg', 'SG (Singapore)'],
                ['syd', 'SYD (Sydney)'],
                ['br', 'BR (Brazil)'],
                ['jh', 'JH (Johannesburg)'],
            ],
        },
        { key: 'pull_zone', label: 'Pull Zone URL (اختياري)', placeholder: 'https://your-pull-zone.b-cdn.net' },
    ],
    dropbox: [{ key: 'access_token', label: 'Access Token', required: true }],
    ftp: [
        {
            key: 'protocol',
            label: 'Protocol',
            type: 'select',
            options: [
                ['ftp', 'FTP'],
                ['sftp', 'SFTP'],
            ],
        },
        { key: 'host', label: 'Host', required: true },
        { key: 'username', label: 'Username', required: true },
        { key: 'password', label: 'Password', type: 'password', required: true },
        { key: 'port', label: 'Port', type: 'number', default: '21', id: 'ftp_port' },
        { key: 'root', label: 'Root Path', default: '/' },
        { key: 'use_tls', label: 'Use TLS', type: 'checkbox', id: 'use_tls' },
        { key: 'passive', label: 'Passive Mode', type: 'checkbox', id: 'passive', default: true },
    ],
    sftp: [
        { key: 'host', label: 'Host', required: true },
        { key: 'username', label: 'Username', required: true },
        { key: 'password', label: 'Password', type: 'password', required: true },
        { key: 'port', label: 'Port', type: 'number', default: '22' },
        { key: 'root', label: 'Root Path', default: '/' },
    ],
    azure: [
        { key: 'account_name', label: 'Account Name', required: true },
        { key: 'account_key', label: 'Account Key', type: 'password', required: true },
        { key: 'container', label: 'Container', required: true },
    ],
};

const KEEP_PLACEHOLDER = 'اتركه فارغاً للحفاظ على القيمة الحالية';

/**
 * Initial values for a driver. On edit (`existing` given) stored values win, secrets stay empty
 * and "Passive Mode" is always pre-checked (as the Blade template did).
 */
export function initialConfig(driver: string, existing?: Record<string, unknown>): ConfigValues {
    const values: ConfigValues = {};
    for (const field of DRIVER_FIELDS[driver] ?? []) {
        const stored = existing?.[field.key];
        if (field.type === 'checkbox') {
            values[field.key] = existing ? (field.key === 'passive' ? true : !!stored) : !!field.default;
        } else if (field.type === 'password') {
            values[field.key] = '';
        } else if (existing && stored !== undefined && stored !== null) {
            values[field.key] = String(stored);
        } else {
            values[field.key] = field.type === 'select' ? (field.options?.[0]?.[0] ?? '') : String(field.default ?? '');
        }
    }
    return values;
}

/** Same payload the Blade "test connection" button built (empty passwords omitted, checkbox = "1" | ""). */
export function testPayload(driver: string, values: ConfigValues): Record<string, string> {
    const data: Record<string, string> = {};
    for (const field of DRIVER_FIELDS[driver] ?? []) {
        const value = values[field.key];
        if (field.type === 'checkbox') data[field.key] = value ? '1' : '';
        else if (field.type === 'password') {
            if (value) data[field.key] = String(value);
        } else data[field.key] = String(value ?? '');
    }
    return data;
}

/** Form submit payload: unchecked checkboxes are not sent (like an HTML form). */
export function submitPayload(driver: string, values: ConfigValues): Record<string, string> {
    const data: Record<string, string> = {};
    for (const field of DRIVER_FIELDS[driver] ?? []) {
        const value = values[field.key];
        if (field.type === 'checkbox') {
            if (value) data[field.key] = '1';
        } else data[field.key] = String(value ?? '');
    }
    return data;
}

interface Props {
    driver: string;
    values: ConfigValues;
    onChange: (key: string, value: ConfigValue) => void;
    editing?: boolean;
}

const Star = () => (
    <>
        {' '}
        <span className="text-danger">*</span>
    </>
);

export default function ConfigFields({ driver, values, onChange, editing = false }: Props) {
    if (!driver) {
        return (
            <div className="alert alert-info mb-0">
                <i className="fas fa-info-circle me-2" />
                يرجى اختيار نوع التخزين لعرض الحقول المطلوبة
            </div>
        );
    }

    const fields = DRIVER_FIELDS[driver];
    if (!fields) {
        return (
            <div className="alert alert-warning mb-0">
                <i className="fas fa-exclamation-triangle me-2" />
                نوع التخزين المحدد غير مدعوم
            </div>
        );
    }

    return (
        <>
            {fields.map((field) => {
                const name = `config[${field.key}]`;
                const value = values[field.key];

                if (field.type === 'checkbox') {
                    return (
                        <div className="mb-3" key={field.key}>
                            <div className="form-check">
                                <input className="form-check-input" type="checkbox" name={name} value="1" id={field.id} checked={!!value} onChange={(e) => onChange(field.key, e.target.checked)} />
                                <label className="form-check-label" htmlFor={field.id}>
                                    {field.label}
                                </label>
                            </div>
                        </div>
                    );
                }

                const label = (
                    <label className="form-label">
                        {field.label}
                        {field.required && <Star />}
                    </label>
                );

                if (field.type === 'select') {
                    return (
                        <div className="mb-3" key={field.key}>
                            {label}
                            <select className="form-select" name={name} value={String(value ?? '')} onChange={(e) => onChange(field.key, e.target.value)}>
                                {field.options!.map(([v, l]) => (
                                    <option key={v} value={v}>
                                        {l}
                                    </option>
                                ))}
                            </select>
                        </div>
                    );
                }

                const isSecret = field.type === 'password';

                return (
                    <Fragment key={field.key}>
                        <div className="mb-3">
                            {label}
                            <input
                                type={field.type ?? 'text'}
                                className="form-control"
                                name={name}
                                id={field.id}
                                value={String(value ?? '')}
                                required={field.required && !(editing && isSecret)}
                                placeholder={editing && isSecret ? KEEP_PLACEHOLDER : field.placeholder}
                                onChange={(e) => onChange(field.key, e.target.value)}
                            />
                        </div>
                    </Fragment>
                );
            })}
        </>
    );
}
