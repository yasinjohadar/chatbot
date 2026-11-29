import { cx } from '@/lib/format';

export type Audience = 'customer' | 'technical' | 'both';

/** Which WhatsApp assistant may use a knowledge source. */
export default function AudienceSelect({ value, onChange, error }: { value: Audience; onChange: (v: Audience) => void; error?: string }) {
    return (
        <div className="col-md-4">
            <label className="form-label">يستخدمه</label>
            <select name="audience" className={cx('form-select', error && 'is-invalid')} value={value} onChange={(e) => onChange(e.target.value as Audience)}>
                <option value="both">خدمة العملاء والمساعد التقني</option>
                <option value="customer">خدمة العملاء فقط (المحادثات الخاصة)</option>
                <option value="technical">المساعد التقني فقط (المجموعات)</option>
            </select>
            {error && <div className="invalid-feedback">{error}</div>}
        </div>
    );
}
