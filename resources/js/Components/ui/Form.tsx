import type { InputHTMLAttributes, ReactNode } from 'react';
import type { Option } from '@/types';
import AppLink from './AppLink';
import { cx } from '@/lib/format';

/** The subset of Inertia's useForm() these fields need. */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export type FormLike = { data: any; setData: (key: any, value: any) => void; errors: Partial<Record<string, string>> };

interface FieldProps {
    form: FormLike;
    name: string;
    label: ReactNode;
    required?: boolean;
    col?: string;
    hint?: ReactNode;
}

function FieldShell({ label, required, error, hint, col, children }: Omit<FieldProps, 'form' | 'name'> & { error?: string; children: ReactNode }) {
    const body = (
        <>
            <label className="form-label fw-semibold">
                {label} {required && <span className="text-danger">*</span>}
            </label>
            {children}
            {error && <div className="invalid-feedback d-block">{error}</div>}
            {hint && <p className="text-muted fs-12 mb-0 mt-1">{hint}</p>}
        </>
    );

    return col ? <div className={col}>{body}</div> : <div className="mb-3">{body}</div>;
}

export function TextField({ form, name, label, required, col, hint, ...input }: FieldProps & Omit<InputHTMLAttributes<HTMLInputElement>, 'form' | 'name'>) {
    const error = form.errors[name];

    return (
        <FieldShell label={label} required={required} error={error} hint={hint} col={col}>
            <input
                {...input}
                name={name}
                required={required}
                className={cx('form-control form-input-enhanced', error && 'is-invalid')}
                value={form.data[name] ?? ''}
                onChange={(e) => form.setData(name, e.target.value)}
            />
        </FieldShell>
    );
}

export function SelectField({ form, name, label, required, col, hint, options }: FieldProps & { options: Option[] }) {
    const error = form.errors[name];

    return (
        <FieldShell label={label} required={required} error={error} hint={hint} col={col}>
            <select className={cx('form-select form-input-enhanced', error && 'is-invalid')} value={form.data[name] ?? ''} onChange={(e) => form.setData(name, e.target.value)}>
                {options.map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.label}
                    </option>
                ))}
            </select>
        </FieldShell>
    );
}

export function SwitchField({ form, name, label, hint }: Omit<FieldProps, 'required' | 'col'>) {
    return (
        <div className="account-switch-panel">
            <div className="form-check form-switch mb-0">
                <input className="form-check-input" type="checkbox" id={name} checked={!!form.data[name]} onChange={(e) => form.setData(name, e.target.checked)} />
                <label className="form-check-label fw-semibold" htmlFor={name}>
                    {label}
                </label>
            </div>
            {hint && <p className="text-muted fs-12 mb-0 mt-2">{hint}</p>}
        </div>
    );
}

export function FormActions({ cancelTo, processing, label = 'حفظ' }: { cancelTo: string; processing: boolean; label?: string }) {
    return (
        <div className="card custom-card form-card">
            <div className="card-body py-3">
                <div className="form-actions border-0 pt-0 mt-0">
                    <AppLink to={cancelTo} className="btn btn-light border px-4">
                        <i className="ri-close-line me-1" /> إلغاء
                    </AppLink>
                    <button type="submit" className="btn btn-primary px-4" disabled={processing}>
                        {processing ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="ri-save-line me-1" />} {label}
                    </button>
                </div>
            </div>
        </div>
    );
}

export function BackButton({ to, label = 'رجوع' }: { to: string; label?: string }) {
    return (
        <AppLink to={to} className="btn btn-light border">
            <i className="ri-arrow-right-line me-1" /> {label}
        </AppLink>
    );
}
