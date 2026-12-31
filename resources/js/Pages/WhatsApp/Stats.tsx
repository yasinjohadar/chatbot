import { Link } from '@inertiajs/react';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { StatGrid } from '@/Components/ui/Cards';
import { cx, formatNumber } from '@/lib/format';

type Period = 'today' | '7d' | '30d' | '90d';
type Reason = 'rated_down' | 'failed' | 'handoff' | 'no_knowledge';

interface FailureRow {
    id: number;
    chat_id: number | null;
    is_group: boolean;
    question: string;
    model: string | null;
    reason: Reason;
    rating: 'up' | 'down' | null;
    error: string | null;
    created_at: string | null;
}

interface ModelRow {
    provider: string | null;
    model: string | null;
    runs: number;
    success_rate: number | null;
    avg_ms: number;
    avg_input: number;
    avg_output: number;
    avg_reasoning: number;
    tokens: number;
    cost: number | null;
    avg_cost: number | null;
    unpriced: number;
}

interface Props {
    period: Period;
    reason: Reason | null;
    failures: {
        total: number;
        answered: number;
        failed: number;
        handoff: number;
        no_knowledge: number;
        success_rate: number | null;
        rated_up: number;
        rated_down: number;
        satisfaction: number | null;
        used_approved: number;
        rows: FailureRow[];
    };
    models: { rows: ModelRow[]; total_cost: number; avg_cost: number | null; avg_ms: number | null; tokens: number; unpriced: number };
    workload: {
        inbound: number;
        bot_replies: number;
        staff_replies: number;
        inbound_groups: number;
        inbound_private: number;
        awaiting_human: number;
        handoffs: number;
        by_hour: number[];
    };
}

const PERIODS: { key: Period; label: string }[] = [
    { key: 'today', label: 'اليوم' },
    { key: '7d', label: '7 أيام' },
    { key: '30d', label: '30 يوماً' },
    { key: '90d', label: '90 يوماً' },
];

const REASONS: Record<Reason, { label: string; cls: string; icon: string }> = {
    rated_down: { label: 'تقييم سلبي', cls: 'badge-soft-danger', icon: 'ri-thumb-down-line' },
    failed: { label: 'فشل النموذج', cls: 'badge-soft-danger', icon: 'ri-error-warning-line' },
    handoff: { label: 'تحويل لموظف', cls: 'badge-soft-warning', icon: 'ri-customer-service-2-line' },
    no_knowledge: { label: 'بلا معرفة', cls: 'badge-soft-info', icon: 'ri-book-open-line' },
};

const usd = (value: number | null | undefined, digits = 4) => (value == null ? '—' : `$${value.toFixed(digits)}`);
const seconds = (ms: number | null | undefined) => (ms == null ? '—' : `${(ms / 1000).toFixed(1)} ث`);
const percent = (value: number | null | undefined) => (value == null ? '—' : `${value}%`);

function Section({ icon, title, hint, children }: { icon: string; title: string; hint?: string; children: React.ReactNode }) {
    return (
        <div className="card custom-card mb-4">
            <div className="card-header">
                <h6 className="mb-0 fw-semibold fs-15">
                    <i className={`${icon} me-1 text-primary`} /> {title}
                </h6>
                {hint && <small className="text-muted d-block mt-1">{hint}</small>}
            </div>
            <div className="card-body">{children}</div>
        </div>
    );
}

function Bar({ label, value, max, tone = 'primary' }: { label: string; value: number; max: number; tone?: string }) {
    const width = max > 0 ? Math.max(value > 0 ? 2 : 0, Math.round((value / max) * 100)) : 0;
    return (
        <div className="d-flex align-items-center gap-2 mb-1">
            <span className="fs-12 text-muted text-nowrap" style={{ minWidth: 64 }}>
                {label}
            </span>
            <div className="progress flex-grow-1" style={{ height: 8 }} role="progressbar" aria-label={label} aria-valuenow={value} aria-valuemin={0} aria-valuemax={max}>
                <div className={`progress-bar bg-${tone}`} style={{ width: `${width}%` }} />
            </div>
            <span className="fs-12 fw-semibold text-nowrap" style={{ minWidth: 40 }}>
                {formatNumber(value)}
            </span>
        </div>
    );
}

export default function Stats({ period, reason, failures, models, workload }: Props) {
    // Keep the other filter when changing one.
    const href = (next: { period?: Period; reason?: Reason | null }) => {
        const r = 'reason' in next ? next.reason : reason;
        return route('admin.whatsapp-stats.index', { period: next.period ?? period, ...(r ? { reason: r } : {}) });
    };

    const maxHour = Math.max(...workload.by_hour, 0);
    const noRuns = failures.total === 0;

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب' }, { label: 'إحصائيات البوت' }]}
                title="إحصائيات البوت"
                subtitle="أين يفشل البوت، وكم يكلّف، وكم يعمل"
                actions={
                    <div className="btn-group" role="group" aria-label="الفترة">
                        {PERIODS.map((p) => (
                            <Link key={p.key} href={href({ period: p.key })} preserveScroll className={cx('btn btn-sm', p.key === period ? 'btn-primary' : 'btn-light border')}>
                                {p.label}
                            </Link>
                        ))}
                    </div>
                }
            />

            {noRuns && (
                <div className="alert alert-info d-flex align-items-center gap-2">
                    <i className="ri-information-line fs-18" />
                    <div>لا توجد ردود ذكاء اصطناعي مسجّلة في هذه الفترة. تُسجَّل الردود منذ تفعيل الإحصائيات فقط؛ قسم «حجم العمل» يشمل الرسائل السابقة أيضاً.</div>
                </div>
            )}

            {/* 1. Where the bot fails */}
            <Section icon="ri-error-warning-line" title="أين يفشل البوت" hint="«بلا معرفة» = أجاب دون أن يجد شيئاً في قاعدة المعرفة، وهو أهم مؤشر على ما ينقصها.">
                <StatGrid
                    items={[
                        { variant: 'green', icon: 'ri-checkbox-circle-line', label: 'ردود جيدة', value: percent(failures.success_rate), hint: `${formatNumber(failures.total)} رداً في الفترة` },
                        { variant: 'orange', icon: 'ri-error-warning-line', label: 'فشل النموذج', value: failures.failed, hint: 'أُرسلت الرسالة الاحتياطية أو صمت' },
                        { variant: 'purple', icon: 'ri-customer-service-2-line', label: 'تحويل لموظف', value: failures.handoff },
                        { variant: 'cyan', icon: 'ri-book-open-line', label: 'بلا معرفة', value: failures.no_knowledge, hint: 'أجاب من معلوماته العامة' },
                        {
                            variant: 'green',
                            icon: 'ri-emotion-happy-line',
                            label: 'رضا الطلاب',
                            value: percent(failures.satisfaction),
                            hint: `👍 ${formatNumber(failures.rated_up)} · 👎 ${formatNumber(failures.rated_down)}`,
                        },
                        { variant: 'purple', icon: 'ri-checkbox-circle-line', label: 'استخدمت أجوبة معتمدة', value: failures.used_approved, hint: 'ردود التزمت بتصحيح الفريق' },
                    ]}
                />
                <div className="mb-3">
                    <AppLink to="admin.whatsapp-review.index" className="btn btn-sm btn-primary">
                        <i className="ri-edit-2-line me-1" /> مراجعة وتصحيح الردود
                    </AppLink>
                </div>

                <div className="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <span className="text-muted fs-13">تصفية:</span>
                    <Link href={href({ reason: null })} preserveScroll className={cx('btn btn-sm', !reason ? 'btn-primary' : 'btn-light border')}>
                        الكل
                    </Link>
                    {(Object.keys(REASONS) as Reason[]).map((r) => (
                        <Link key={r} href={href({ reason: r })} preserveScroll className={cx('btn btn-sm', reason === r ? 'btn-primary' : 'btn-light border')}>
                            {REASONS[r].label}
                        </Link>
                    ))}
                </div>

                <div className="table-responsive">
                    <table className="table data-table mb-0">
                        <thead>
                            <tr>
                                <th style={{ minWidth: 130 }}>الوقت</th>
                                <th style={{ minWidth: 90 }}>النوع</th>
                                <th style={{ minWidth: 260 }}>السؤال</th>
                                <th style={{ minWidth: 120 }}>السبب</th>
                                <th style={{ minWidth: 140 }}>النموذج</th>
                                <th style={{ minWidth: 90 }} />
                            </tr>
                        </thead>
                        <tbody>
                            {failures.rows.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="text-center text-muted py-4">
                                        لا توجد أسئلة في هذه الفئة.
                                    </td>
                                </tr>
                            ) : (
                                failures.rows.map((row) => (
                                    <tr key={row.id}>
                                        <td className="fs-12 text-muted" dir="ltr">
                                            {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                        </td>
                                        <td>{row.is_group ? <span className="badge-soft badge-soft-primary">مجموعة</span> : <span className="badge-soft badge-soft-secondary">خاص</span>}</td>
                                        <td>
                                            <details>
                                                <summary className="text-truncate" style={{ maxWidth: 420 }}>
                                                    {row.question || '—'}
                                                </summary>
                                                <div className="mt-2 fs-13" style={{ whiteSpace: 'pre-wrap' }}>
                                                    {row.question}
                                                </div>
                                                {row.error && (
                                                    <div className="mt-2 fs-12 text-danger" dir="ltr">
                                                        {row.error}
                                                    </div>
                                                )}
                                            </details>
                                        </td>
                                        <td>
                                            <span className={`badge-soft ${REASONS[row.reason].cls}`}>
                                                <i className={`${REASONS[row.reason].icon} me-1`} />
                                                {REASONS[row.reason].label}
                                            </span>
                                        </td>
                                        <td>
                                            <code className="fs-12">{row.model ?? '—'}</code>
                                        </td>
                                        <td>
                                            {row.chat_id && (
                                                <AppLink to="admin.whatsapp-chats.inbox" params={{ chat: row.chat_id }} className="btn btn-sm btn-light border">
                                                    فتح المحادثة
                                                </AppLink>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                {failures.rows.length === 50 && <small className="text-muted d-block mt-2">تُعرض آخر 50 فقط.</small>}
            </Section>

            {/* 2. Cost & performance */}
            <Section icon="ri-money-dollar-circle-line" title="التكلفة والأداء" hint="التكلفة تقريبية من أسعار النماذج في صفحة الموديلات، وتُحسب لحظة الرد.">
                <StatGrid
                    items={[
                        { variant: 'purple', icon: 'ri-money-dollar-circle-line', label: 'إجمالي التكلفة', value: usd(models.total_cost, 2) },
                        { variant: 'cyan', icon: 'ri-price-tag-3-line', label: 'متوسط تكلفة الرد', value: usd(models.avg_cost, 4) },
                        { variant: 'green', icon: 'ri-timer-line', label: 'متوسط مدة الرد', value: seconds(models.avg_ms) },
                        { variant: 'orange', icon: 'ri-stack-line', label: 'إجمالي التوكنز', value: formatNumber(models.tokens) },
                    ]}
                />

                {models.unpriced > 0 && (
                    <div className="alert alert-warning py-2 small">
                        <i className="ri-price-tag-3-line me-1" /> {formatNumber(models.unpriced)} رداً من نماذج بلا سعر، فهي غير محسوبة في التكلفة. أضف السعر في{' '}
                        <AppLink to="admin.ai.models.index">صفحة الموديلات</AppLink>.
                    </div>
                )}

                <div className="table-responsive">
                    <table className="table data-table mb-0">
                        <thead>
                            <tr>
                                <th style={{ minWidth: 180 }}>النموذج</th>
                                <th>الردود</th>
                                <th>نجاح</th>
                                <th>متوسط المدة</th>
                                <th>مدخل / مخرج / تفكير (متوسط)</th>
                                <th>التكلفة</th>
                                <th>متوسط الرد</th>
                            </tr>
                        </thead>
                        <tbody>
                            {models.rows.length === 0 ? (
                                <tr>
                                    <td colSpan={7} className="text-center text-muted py-4">
                                        لا توجد بيانات بعد.
                                    </td>
                                </tr>
                            ) : (
                                models.rows.map((m) => (
                                    <tr key={`${m.provider}/${m.model}`}>
                                        <td>
                                            <code className="fs-12">{m.model ?? '—'}</code>
                                            <span className="text-muted fs-11 d-block">{m.provider}</span>
                                        </td>
                                        <td>{formatNumber(m.runs)}</td>
                                        <td>{percent(m.success_rate)}</td>
                                        <td>{seconds(m.avg_ms)}</td>
                                        <td dir="ltr" className="fs-12">
                                            {formatNumber(m.avg_input)} / {formatNumber(m.avg_output)} / {formatNumber(m.avg_reasoning)}
                                        </td>
                                        <td>{m.cost == null ? <span className="text-muted">—</span> : usd(m.cost, 4)}</td>
                                        <td>{usd(m.avg_cost, 5)}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </Section>

            {/* 3. Workload */}
            <Section icon="ri-bar-chart-horizontal-line" title="حجم العمل" hint="من سجل الرسائل، فيشمل ما قبل تفعيل الإحصائيات.">
                <StatGrid
                    items={[
                        { variant: 'purple', icon: 'ri-chat-download-line', label: 'رسائل واردة', value: workload.inbound },
                        { variant: 'green', icon: 'ri-robot-2-line', label: 'ردود البوت', value: workload.bot_replies, hint: 'رسائل وملفات' },
                        { variant: 'cyan', icon: 'ri-user-voice-line', label: 'ردود الموظفين', value: workload.staff_replies, hint: `${formatNumber(workload.handoffs)} تحويلاً في الفترة` },
                        { variant: 'orange', icon: 'ri-customer-service-2-line', label: 'ينتظرون موظفاً الآن', value: workload.awaiting_human },
                    ]}
                />

                <div className="row">
                    <div className="col-lg-4 mb-3">
                        <h6 className="fw-semibold fs-14 mb-3">الرسائل الواردة حسب النوع</h6>
                        <Bar label="خاص" value={workload.inbound_private} max={workload.inbound} />
                        <Bar label="مجموعات" value={workload.inbound_groups} max={workload.inbound} tone="info" />
                    </div>
                    <div className="col-lg-8 mb-3">
                        <h6 className="fw-semibold fs-14 mb-3">أوقات الذروة (الرسائل الواردة بالساعة)</h6>
                        <div className="row">
                            {[0, 12].map((start) => (
                                <div className="col-md-6" key={start}>
                                    {workload.by_hour.slice(start, start + 12).map((count, i) => (
                                        <Bar key={start + i} label={`${String(start + i).padStart(2, '0')}:00`} value={count} max={maxHour} />
                                    ))}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </Section>
        </>
    );
}
