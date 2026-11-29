import { useForm } from '@inertiajs/react';
import { useEffect, useState, type FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import StudentPicker, { type StudentOption } from '@/Components/WhatsApp/StudentPicker';
import { http } from '@/lib/http';
import { cx } from '@/lib/format';

export default function Send() {
    const form = useForm({
        send_type: 'individual' as 'individual' | 'broadcast',
        student_id: '' as number | '',
        to: '',
        type: 'text' as 'text' | 'template',
        message: '',
        template_name: '',
        language: 'ar',
    });
    const [student, setStudent] = useState<StudentOption | null>(null);
    const [studentsCount, setStudentsCount] = useState(0);
    const { data, setData, errors } = form;
    const isBroadcast = data.send_type === 'broadcast';
    const isTemplate = data.type === 'template';

    // Update students count via AJAX when switching to broadcast
    useEffect(() => {
        if (!isBroadcast) return;
        http.get<{ count?: number }>(route('admin.whatsapp-messages.broadcast.students-count'))
            .then((res) => setStudentsCount(res.count || 0))
            .catch((error) => console.error('Error fetching students count:', error));
    }, [isBroadcast]);

    const pickStudent = (s: StudentOption | null) => {
        setStudent(s);
        form.setData((prev) => ({ ...prev, student_id: s ? s.id : '', to: s ? (s.phone || '').trim() : '' }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (!isBroadcast && !data.to) {
            alert('يرجى إدخال رقم الهاتف');
            return;
        }
        if (data.type === 'text' && !data.message.trim()) {
            alert('يرجى إدخال نص الرسالة');
            return;
        }
        form.transform((d) => (d.send_type === 'broadcast' ? { ...d, student_id: '', to: '' } : d));
        form.post(route('admin.whatsapp-messages.broadcast'));
    };

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب', to: 'admin.whatsapp-messages.index' }, { label: 'إرسال رسالة' }]}
                title="إرسال رسالة WhatsApp"
                subtitle="إرسال فردي أو جماعي عبر WhatsApp"
                actions={
                    <AppLink to="admin.whatsapp-messages.index" className="btn btn-light border btn-wave">
                        <i className="ri-arrow-right-line me-1" /> رجوع
                    </AppLink>
                }
            />

            <div className="row">
                <div className="col-lg-8">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-send-plane-line me-1 text-primary" /> إرسال رسالة جديدة
                            </h6>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submit} id="message-form">
                                <div className="mb-3">
                                    <label className="form-label">
                                        نوع الإرسال <span className="text-danger">*</span>
                                    </label>
                                    <div>
                                        <div className="form-check form-check-inline">
                                            <input
                                                className="form-check-input"
                                                type="radio"
                                                name="send_type"
                                                id="send_type_individual"
                                                value="individual"
                                                checked={!isBroadcast}
                                                onChange={() => setData('send_type', 'individual')}
                                                required
                                            />
                                            <label className="form-check-label" htmlFor="send_type_individual">
                                                إرسال فردي
                                            </label>
                                        </div>
                                        <div className="form-check form-check-inline">
                                            <input
                                                className="form-check-input"
                                                type="radio"
                                                name="send_type"
                                                id="send_type_broadcast"
                                                value="broadcast"
                                                checked={isBroadcast}
                                                onChange={() => setData('send_type', 'broadcast')}
                                            />
                                            <label className="form-check-label" htmlFor="send_type_broadcast">
                                                إرسال جماعي
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                {/* Individual send fields */}
                                <div id="individual-fields" style={{ display: isBroadcast ? 'none' : 'block' }}>
                                    <div className="mb-3">
                                        <label htmlFor="student_search" className="form-label">
                                            البحث عن طالب <span className="text-muted">(اختياري)</span>
                                        </label>
                                        <StudentPicker id="student_search" value={student} onChange={pickStudent} invalid={!!errors.student_id} />
                                        <small className="text-muted">يمكنك البحث عن طالب لاستخدام رقمه والمتغيرات تلقائياً</small>
                                        {errors.student_id && <div className="invalid-feedback d-block">{errors.student_id}</div>}
                                    </div>

                                    <div className="mb-3">
                                        <label htmlFor="to" className="form-label">
                                            رقم الهاتف <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            className={cx('form-control', errors.to && 'is-invalid')}
                                            id="to"
                                            name="to"
                                            value={data.to}
                                            onChange={(e) => setData('to', e.target.value)}
                                            placeholder="+905519665883"
                                            pattern="^\+[1-9]\d{1,14}$"
                                            required={!isBroadcast && !student}
                                        />
                                        <small className="text-muted">يجب أن يبدأ بـ + متبوعاً برمز الدولة (سيتم ملؤه تلقائياً عند اختيار طالب)</small>
                                        {errors.to && <div className="invalid-feedback">{errors.to}</div>}
                                    </div>

                                    <div className="mb-3" id="individual-placeholders-info" style={{ display: student ? 'block' : 'none' }}>
                                        <small className="text-muted">
                                            <strong>متغيرات متاحة عند اختيار طالب:</strong>
                                            <br />
                                            <code>{'{student_name}'}</code> - اسم الطالب
                                            <br />
                                            <code>{'{student_email}'}</code> - بريد الطالب
                                            <br />
                                        </small>
                                    </div>
                                </div>

                                {/* Broadcast fields */}
                                <div id="broadcast-fields" style={{ display: isBroadcast ? 'block' : 'none' }}>
                                    <div className="mb-3">
                                        <div className="alert alert-info">
                                            <strong>الإرسال الجماعي:</strong> يُرسل إلى جميع المستخدمين الذين لديهم رقم هاتف مسجّل.
                                            <br />
                                            <strong>عدد المستلمين:</strong> <span id="students-count">{studentsCount}</span>
                                        </div>
                                    </div>
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="type" className="form-label">
                                        نوع الرسالة <span className="text-danger">*</span>
                                    </label>
                                    <select
                                        className={cx('form-select', errors.type && 'is-invalid')}
                                        id="type"
                                        name="type"
                                        required
                                        value={data.type}
                                        onChange={(e) => setData('type', e.target.value as 'text' | 'template')}
                                    >
                                        <option value="text">نص</option>
                                        <option value="template">قالب</option>
                                    </select>
                                    {errors.type && <div className="invalid-feedback">{errors.type}</div>}
                                </div>

                                <div className="mb-3" id="message-field" style={{ display: isTemplate ? 'none' : 'block' }}>
                                    <label htmlFor="message" className="form-label">
                                        الرسالة <span className="text-danger">*</span>
                                    </label>
                                    <textarea
                                        className={cx('form-control', errors.message && 'is-invalid')}
                                        id="message"
                                        name="message"
                                        rows={5}
                                        required={!isTemplate}
                                        value={data.message}
                                        onChange={(e) => setData('message', e.target.value)}
                                    />
                                    <div id="placeholders-info" style={{ display: isBroadcast ? 'block' : 'none' }} className="mt-2">
                                        <small className="text-muted">
                                            <strong>متغيرات متاحة للإرسال الجماعي:</strong>
                                            <br />
                                            <code>{'{student_name}'}</code> - اسم الطالب
                                            <br />
                                            <code>{'{student_email}'}</code> - بريد الطالب
                                            <br />
                                        </small>
                                    </div>
                                    {errors.message && <div className="invalid-feedback">{errors.message}</div>}
                                </div>

                                <div className="mb-3" id="template-fields" style={{ display: isTemplate ? 'block' : 'none' }}>
                                    <div className="mb-3">
                                        <label htmlFor="template_name" className="form-label">
                                            اسم القالب <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            className={cx('form-control', errors.template_name && 'is-invalid')}
                                            id="template_name"
                                            name="template_name"
                                            value={data.template_name}
                                            onChange={(e) => setData('template_name', e.target.value)}
                                            placeholder="اسم القالب المعتمد في Meta"
                                            required={isTemplate}
                                        />
                                        <small className="text-muted">يجب أن يكون القالب معتمداً في Meta Business Account</small>
                                        {errors.template_name && <div className="invalid-feedback">{errors.template_name}</div>}
                                    </div>
                                    <div className="mb-3">
                                        <label htmlFor="language" className="form-label">
                                            رمز اللغة <span className="text-danger">*</span>
                                        </label>
                                        <select
                                            className={cx('form-select', errors.language && 'is-invalid')}
                                            id="language"
                                            name="language"
                                            value={data.language}
                                            onChange={(e) => setData('language', e.target.value)}
                                            required={isTemplate}
                                        >
                                            <option value="ar">العربية (ar)</option>
                                            <option value="en">الإنجليزية (en)</option>
                                            <option value="fr">الفرنسية (fr)</option>
                                            <option value="es">الإسبانية (es)</option>
                                        </select>
                                        {errors.language && <div className="invalid-feedback">{errors.language}</div>}
                                    </div>
                                </div>

                                <div className="d-flex gap-2 pt-2">
                                    <button type="submit" className="btn btn-primary btn-wave" disabled={form.processing}>
                                        <i className="ri-send-plane-line me-1" /> إرسال
                                    </button>
                                    <AppLink to="admin.whatsapp-messages.index" className="btn btn-light border">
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
