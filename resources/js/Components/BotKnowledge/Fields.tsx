import { router } from '@inertiajs/react';
import type { InputHTMLAttributes, ReactNode, TextareaHTMLAttributes } from 'react';
import AppLink from '@/Components/ui/AppLink';
import type { FormLike } from '@/Components/ui/Form';
import { cx } from '@/lib/format';

/**
 * Plain Bootstrap fields matching the original bot-knowledge Blade forms
 * (`form-label` + `form-control` + `invalid-feedback`), wired to Inertia useForm.
 */

interface BaseProps {
    form: FormLike;
    name: string;
    label: ReactNode;
    required?: boolean;
    /** Wrapper class (defaults to `mb-3`). */
    wrapper?: string;
    /** Help text rendered as <small class="text-muted"> right after the control. */
    help?: ReactNode;
}

function Label({ name, label, required }: Pick<BaseProps, 'name' | 'label' | 'required'>) {
    return (
        <label htmlFor={name} className="form-label">
            {label}
            {required && (
                <>
                    {' '}
                    <span className="text-danger">*</span>
                </>
            )}
        </label>
    );
}

function Error({ message }: { message?: string }) {
    return message ? <div className="invalid-feedback">{message}</div> : null;
}

export function InputField({ form, name, label, required, wrapper = 'mb-3', help, ...input }: BaseProps & Omit<InputHTMLAttributes<HTMLInputElement>, 'form' | 'name'>) {
    const error = form.errors[name];

    return (
        <div className={wrapper}>
            <Label name={name} label={label} required={required} />
            <input
                type="text"
                {...input}
                id={name}
                name={name}
                required={required}
                className={cx('form-control', error && 'is-invalid')}
                value={form.data[name] ?? ''}
                onChange={(e) => form.setData(name, e.target.value)}
            />
            {help && <small className="text-muted">{help}</small>}
            <Error message={error} />
        </div>
    );
}

export function TextareaField({ form, name, label, required, wrapper = 'mb-3', help, ...textarea }: BaseProps & Omit<TextareaHTMLAttributes<HTMLTextAreaElement>, 'form' | 'name'>) {
    const error = form.errors[name];

    return (
        <div className={wrapper}>
            <Label name={name} label={label} required={required} />
            <textarea
                {...textarea}
                id={name}
                name={name}
                required={required}
                className={cx('form-control', error && 'is-invalid')}
                value={form.data[name] ?? ''}
                onChange={(e) => form.setData(name, e.target.value)}
            />
            {help && <small className="text-muted">{help}</small>}
            <Error message={error} />
        </div>
    );
}

export function SelectField({
    form,
    name,
    label,
    required,
    wrapper = 'mb-3',
    placeholder,
    options,
}: BaseProps & { placeholder?: string; options: { id: number | string; name: string }[] }) {
    const error = form.errors[name];

    return (
        <div className={wrapper}>
            <Label name={name} label={label} required={required} />
            <select
                id={name}
                name={name}
                required={required}
                className={cx('form-select', error && 'is-invalid')}
                value={form.data[name] ?? ''}
                onChange={(e) => form.setData(name, e.target.value)}
            >
                {placeholder !== undefined && <option value="">{placeholder}</option>}
                {options.map((o) => (
                    <option key={o.id} value={o.id}>
                        {o.name}
                    </option>
                ))}
            </select>
            <Error message={error} />
        </div>
    );
}

export function SwitchField({ form, name, label, wrapper = 'mb-3' }: { form: FormLike; name: string; label: ReactNode; wrapper?: string }) {
    return (
        <div className={wrapper}>
            <div className="form-check form-switch">
                <input className="form-check-input" type="checkbox" id={name} name={name} checked={!!form.data[name]} onChange={(e) => form.setData(name, e.target.checked)} />
                <label className="form-check-label" htmlFor={name}>
                    {label}
                </label>
            </div>
        </div>
    );
}

/** "رجوع" header action used by the bot-knowledge form pages. */
export function BackLink({ to }: { to: string }) {
    return (
        <AppLink to={to} className="btn btn-light border btn-wave">
            <i className="ri-arrow-right-line me-1" /> رجوع
        </AppLink>
    );
}

/** Save / cancel row under the bot-knowledge forms. */
export function SubmitRow({ cancelTo, processing, icon = 'ri-save-line', label = 'حفظ' }: { cancelTo: string; processing: boolean; icon?: string; label?: string }) {
    return (
        <div className="d-flex gap-2 flex-wrap">
            <button type="submit" className="btn btn-primary btn-lg px-4" disabled={processing}>
                <i className={`${icon} me-1`} /> {label}
            </button>
            <AppLink to={cancelTo} className="btn btn-light border btn-lg px-4">
                إلغاء
            </AppLink>
        </div>
    );
}

/** Active/inactive pill button that posts to a toggle-active route (same as the Blade inline form). */
export function ActiveToggle({ active, url }: { active: boolean; url: string }) {
    return (
        <button type="button" className={`btn btn-sm ${active ? 'btn-success' : 'btn-outline-secondary'}`} onClick={() => router.post(url, {}, { preserveScroll: true })}>
            {active ? 'نشط' : 'غير نشط'}
        </button>
    );
}

/** Native confirm() then DELETE, exactly like the Blade `onsubmit="return confirm(...)"` forms. */
export function confirmDelete(url: string, message: string) {
    if (window.confirm(message)) {
        router.delete(url, { preserveScroll: true });
    }
}

/** POST without confirmation (reprocess, sync, ...). */
export function postAction(url: string) {
    router.post(url, {}, { preserveScroll: true });
}
