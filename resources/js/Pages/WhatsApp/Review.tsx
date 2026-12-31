import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { EmptyState } from '@/Components/ui/Cards';
import { Pagination } from '@/Components/ui/DataTable';
import { cx, formatNumber } from '@/lib/format';
import type { Paginated } from '@/types';

type Reason = 'rated_down' | 'failed' | 'handoff' | 'no_knowledge';
type Audience = 'customer' | 'technical' | 'both';

interface ReplyPart {
    type: 'text' | 'document';
    text: string;
    file_name?: string;
}

interface RunRow {
    id: number;
    chat_id: number | null;
    is_group: boolean;
    mode: 'customer' | 'technical';
    audience: Audience;
    question: string;
    reason: Reason | null;
    rating: 'up' | 'down' | null;
    model: string | null;
    error: string | null;
    review_action: 'corrected' | 'ok' | 'dismissed' | null;
    created_at: string | null;
    replies: ReplyPart[];
}

interface Props {
    runs: Paginated<RunRow>;
    filters: { reason: Reason | ''; status: 'pending' | 'reviewed' };
    counts: Record<'all' | Reason, number>;
}

const REASONS: Record<Reason, { label: string; cls: string; icon: string }> = {
    rated_down: { label: 'تقييم سلبي 👎', cls: 'badge-soft-danger', icon: 'ri-thumb-down-line' },
    failed: { label: 'فشل النموذج', cls: 'badge-soft-danger', icon: 'ri-error-warning-line' },
    handoff: { label: 'تحويل لموظف', cls: 'badge-soft-warning', icon: 'ri-customer-service-2-line' },
    no_knowledge: { label: 'بلا معرفة', cls: 'badge-soft-info', icon: 'ri-book-open-line' },
};

const REVIEW_LABELS = { corrected: 'صُحّح', ok: 'الرد صحيح', dismissed: 'تم التجاهل' } as const;

const AUDIENCES: { id: Audience; name: string }[] = [
    { id: 'technical', name: 'المساعد التقني (المجموعات)' },
    { id: 'customer', name: 'خدمة العملاء (الخاص)' },
    { id: 'both', name: 'كلاهما' },
];

/** The bot's reply as one editable text (files appended as code blocks). */
const replyAsText = (run: RunRow) =>
    run.replies
        .map((p) => (p.type === 'document' ? (p.text ? '```\n' + p.text.trimEnd() + '\n```' : '') : p.text.replace(/^📎 .*$/gm, '').trim()))
        .filter(Boolean)
        .join('\n\n');

function CorrectModal({ run, onHide }: { run: RunRow; onHide: () => void }) {
    const form = useForm({ question: run.question, answer: replyAsText(run), audience: run.audience });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('admin.whatsapp-review.correct', run.id), { preserveScroll: true, onSuccess: onHide });
    };

    return (
        <Modal show onHide={onHide} size="lg" aria-labelledby="correct-title">
            <form onSubmit={submit}>
                <Modal.Header closeButton closeLabel="إغلاق">
                    <Modal.Title as="h5" id="correct-title">
                        كتابة الجواب الصحيح
                    </Modal.Title>
                </Modal.Header>
                <Modal.Body>
                    <div className="mb-3">
                        <label className="form-label fw-semibold" htmlFor="c-question">
                            السؤال
                        </label>
                        <textarea id="c-question" className={cx('form-control', form.errors.question && 'is-invalid')} rows={2} value={form.data.question} onChange={(e) => form.setData('question', e.target.value)} />
                        <small className="text-muted">صِغه بشكل عام كما قد يسأله طلاب آخرون؛ البوت يطابق بالمعنى.</small>
                        {form.errors.question && <div className="invalid-feedback">{form.errors.question}</div>}
                    </div>
                    <div className="mb-3">
                        <label className="form-label fw-semibold" htmlFor="c-answer">
                            الجواب الصحيح
                        </label>
                        <textarea id="c-answer" dir="auto" className={cx('form-control font-monospace fs-13', form.errors.answer && 'is-invalid')} rows={12} value={form.data.answer} onChange={(e) => form.setData('answer', e.target.value)} />
                        <small className="text-muted">مملوء برد البوت لتعدّله. يلتزم البوت بمضمونه (الحقائق والكود) ويعيد صياغته.</small>
                        {form.errors.answer && <div className="invalid-feedback">{form.errors.answer}</div>}
                    </div>
                    <div className="col-md-6">
                        <label className="form-label fw-semibold" htmlFor="c-audience">
                            يُستخدم في
                        </label>
                        <select id="c-audience" className="form-select" value={form.data.audience} onChange={(e) => form.setData('audience', e.target.value as Audience)}>
                            {AUDIENCES.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </Modal.Body>
                <Modal.Footer>
                    <button type="button" className="btn btn-light border" onClick={onHide}>
                        إلغاء
                    </button>
                    <button type="submit" className="btn btn-primary" disabled={form.processing}>
                        <i className="ri-save-line me-1" /> حفظ كجواب معتمد
                    </button>
                </Modal.Footer>
            </form>
        </Modal>
    );
}

export default function Review({ runs, filters, counts }: Props) {
    const [correcting, setCorrecting] = useState<RunRow | null>(null);

    const href = (next: Partial<Props['filters']>) => {
        const f = { ...filters, ...next };
        return route('admin.whatsapp-review.index', { ...(f.reason ? { reason: f.reason } : {}), ...(f.status === 'reviewed' ? { status: 'reviewed' } : {}) });
    };
    const mark = (run: RunRow, action: 'ok' | 'dismissed') => router.post(route('admin.whatsapp-review.mark', run.id), { action }, { preserveScroll: true });

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب' }, { label: 'مراجعة الردود' }]}
                title="مراجعة الردود"
                subtitle="الردود التي قيّمها الطلاب سلباً أو تعثّر فيها البوت. التصحيح يصبح جواباً معتمداً يلتزم به البوت."
                actions={
                    <AppLink to="admin.bot-knowledge.approved-answers.index" className="btn btn-light border">
                        <i className="ri-checkbox-circle-line me-1" /> الأجوبة المعتمدة
                    </AppLink>
                }
            />

            <div className="card custom-card mb-4">
                <div className="card-body d-flex flex-wrap gap-2 align-items-center">
                    <div className="btn-group me-3" role="group" aria-label="الحالة">
                        <Link href={href({ status: 'pending' })} className={cx('btn btn-sm', filters.status === 'pending' ? 'btn-primary' : 'btn-light border')}>
                            بانتظار المراجعة
                        </Link>
                        <Link href={href({ status: 'reviewed' })} className={cx('btn btn-sm', filters.status === 'reviewed' ? 'btn-primary' : 'btn-light border')}>
                            تمت مراجعتها
                        </Link>
                    </div>
                    <Link href={href({ reason: '' })} className={cx('btn btn-sm', !filters.reason ? 'btn-primary' : 'btn-light border')}>
                        الكل <span className="ms-1 opacity-75">({formatNumber(counts.all)})</span>
                    </Link>
                    {(Object.keys(REASONS) as Reason[]).map((r) => (
                        <Link key={r} href={href({ reason: r })} className={cx('btn btn-sm', filters.reason === r ? 'btn-primary' : 'btn-light border')}>
                            {REASONS[r].label} <span className="ms-1 opacity-75">({formatNumber(counts[r])})</span>
                        </Link>
                    ))}
                </div>
            </div>

            {runs.data.length === 0 ? (
                <div className="card custom-card">
                    <div className="card-body">
                        <EmptyState icon="ri-checkbox-circle-line" title="لا شيء هنا" text={filters.status === 'pending' ? 'لا توجد ردود بانتظار المراجعة في هذه الفئة.' : 'لم تُراجَع ردود في هذه الفئة بعد.'} />
                    </div>
                </div>
            ) : (
                runs.data.map((run) => (
                    <div className="card custom-card mb-3" key={run.id}>
                        <div className="card-header d-flex flex-wrap gap-2 align-items-center">
                            {run.reason && (
                                <span className={`badge-soft ${REASONS[run.reason].cls}`}>
                                    <i className={`${REASONS[run.reason].icon} me-1`} />
                                    {REASONS[run.reason].label}
                                </span>
                            )}
                            {run.rating === 'up' && <span className="badge-soft badge-soft-success">👍 الطالب</span>}
                            <span className={cx('badge-soft', run.is_group ? 'badge-soft-primary' : 'badge-soft-secondary')}>{run.is_group ? 'مجموعة' : 'خاص'}</span>
                            {run.review_action && <span className="badge-soft badge-soft-success">{REVIEW_LABELS[run.review_action]}</span>}
                            <span className="text-muted fs-12 ms-auto" dir="ltr">
                                {run.model} · {run.created_at ? new Date(run.created_at).toLocaleString() : ''}
                            </span>
                        </div>
                        <div className="card-body">
                            <div className="mb-3">
                                <div className="fs-12 text-muted mb-1">
                                    <i className="ri-question-line me-1" /> السؤال
                                </div>
                                <div className="fw-medium" style={{ whiteSpace: 'pre-wrap' }}>
                                    {run.question || '—'}
                                </div>
                            </div>
                            <div className="fs-12 text-muted mb-1">
                                <i className="ri-robot-2-line me-1" /> رد البوت
                            </div>
                            {run.replies.length === 0 ? (
                                <div className="text-muted fs-13">{run.error ? <span dir="ltr">{run.error}</span> : 'لم يُرسل رد.'}</div>
                            ) : (
                                run.replies.map((part, i) =>
                                    part.type === 'document' ? (
                                        <details key={i} className="alert alert-light border py-2 mb-2">
                                            <summary>
                                                <i className="ri-file-code-line me-1" /> {part.file_name}
                                            </summary>
                                            <pre className="mb-0 mt-2 small" dir="ltr" style={{ whiteSpace: 'pre-wrap' }}>
                                                {part.text || '(المحتوى غير محفوظ)'}
                                            </pre>
                                        </details>
                                    ) : (
                                        <div key={i} className="alert alert-light border py-2 mb-2 fs-13" style={{ whiteSpace: 'pre-wrap' }}>
                                            {part.text}
                                        </div>
                                    ),
                                )
                            )}
                            <div className="d-flex flex-wrap gap-2 mt-3">
                                <button type="button" className="btn btn-primary btn-sm" onClick={() => setCorrecting(run)}>
                                    <i className="ri-edit-2-line me-1" /> كتابة الجواب الصحيح
                                </button>
                                {!run.review_action && (
                                    <>
                                        <button type="button" className="btn btn-light border btn-sm" onClick={() => mark(run, 'ok')}>
                                            <i className="ri-check-line me-1" /> الرد صحيح
                                        </button>
                                        <button type="button" className="btn btn-light border btn-sm" onClick={() => mark(run, 'dismissed')}>
                                            تجاهل
                                        </button>
                                    </>
                                )}
                                {run.chat_id && (
                                    <AppLink to="admin.whatsapp-chats.inbox" params={{ chat: run.chat_id }} className="btn btn-link btn-sm ms-auto">
                                        فتح المحادثة
                                    </AppLink>
                                )}
                            </div>
                        </div>
                    </div>
                ))
            )}

            {runs.last_page > 1 && <Pagination links={runs.links} />}

            {correcting && <CorrectModal run={correcting} onHide={() => setCorrecting(null)} />}
        </>
    );
}
