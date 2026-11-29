import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { HttpError, http } from '@/lib/http';

interface WhatsAppSettings {
    whatsapp_enabled: boolean;
    timeout: number;
    delay_between_messages: number;
    delay_between_broadcasts: number;
    max_messages_per_minute: number;
    random_delay_enabled: boolean;
    min_delay: number;
    max_delay: number;
    auto_reply: boolean;
    auto_reply_use_ai: boolean;
    auto_reply_message: string;
    auto_reply_ai_system_prompt: string;
    auto_reply_evolution_instance: string;
    auto_reply_initial_delay_min: number;
    auto_reply_initial_delay_max: number;
    auto_reply_typing_duration: number;
    auto_reply_debounce_seconds: number;
    auto_reply_max_chunks: number;
    auto_reply_chunk_max_chars: number;
    auto_reply_contact_cooldown: number;
    auto_reply_test_phone: string;
    auto_reply_private_enabled: boolean;
    auto_reply_groups_enabled: boolean;
    auto_reply_allowed_groups: string;
    auto_reply_web_search_enabled: boolean;
    auto_reply_customer_web_domains: string;
    auto_reply_tech_web_domains: string;
    auto_reply_tech_system_prompt: string;
    auto_reply_search_provider: 'none' | 'tavily' | 'brave';
    auto_reply_search_api_key: string;
    auto_reply_handoff_message: string;
    auto_reply_staff_pause_minutes: number;
    auto_reply_handoff_max_hours: number;
    auto_reply_history_messages: number;
    auto_reply_voice_enabled: boolean;
    auto_reply_images_enabled: boolean;
}

type TextKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends string ? K : never }[keyof WhatsAppSettings];

interface TestReply {
    text: string | null;
    tools: { tool: string; input: string; sources: string[] }[];
    sources: string[];
    handoff: boolean;
    web_mode: string;
    error: string | null;
}

interface GroupOption {
    jid: string;
    name: string;
    size: number;
}

const TOOL_LABELS: Record<string, string> = {
    search_knowledge_base: 'بحث في المعرفة الداخلية',
    get_marketing_facts: 'الحقائق التسويقية',
    request_human_handoff: 'تحويل لموظف',
    search_web: 'بحث في الويب',
    fetch_page: 'قراءة صفحة',
};

type NumberKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends number ? K : never }[keyof WhatsAppSettings];
type BoolKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends boolean ? K : never }[keyof WhatsAppSettings];

type TestState = { status: 'loading' } | { status: 'done'; success: boolean; message: string } | null;

function SectionCard({ icon, title, children }: { icon: string; title: string; children: ReactNode }) {
    return (
        <div className="card custom-card form-card border mb-4">
            <div className="card-header">
                <h6 className="mb-0 fw-semibold fs-15">
                    <i className={`${icon} me-1 text-primary`} /> {title}
                </h6>
            </div>
            <div className="card-body">
                <div className="row">{children}</div>
            </div>
        </div>
    );
}

export default function Settings({ settings, hasSearchKey }: { settings: WhatsAppSettings; hasSearchKey: boolean }) {
    const form = useForm<WhatsAppSettings>({ ...settings });
    const { data, setData, errors } = form;
    const [test, setTest] = useState<TestState>(null);
    const [showTest, setShowTest] = useState(false);
    const [question, setQuestion] = useState('');
    const [mode, setMode] = useState<'customer' | 'technical'>('customer');
    const [reply, setReply] = useState<TestReply | null>(null);
    const [replyLoading, setReplyLoading] = useState(false);
    const [groups, setGroups] = useState<GroupOption[] | null>(null);
    const [groupsError, setGroupsError] = useState<string | null>(null);

    const textarea = (name: TextKey, label: ReactNode, rows: number, hint?: ReactNode, placeholder?: string, dir?: 'ltr') => (
        <div className="col-md-12 mb-3">
            <label className="form-label">{label}</label>
            <textarea className="form-control" name={name} id={name} rows={rows} dir={dir} placeholder={placeholder} value={(data[name] as string) ?? ''} onChange={(e) => setData(name, e.target.value)} />
            {hint && <small className="text-muted">{hint}</small>}
            {errors[name] && <div className="text-danger small mt-1">{errors[name]}</div>}
        </div>
    );

    const allowedGroups = data.auto_reply_allowed_groups.split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
    const toggleGroup = (jid: string) =>
        setData('auto_reply_allowed_groups', (allowedGroups.includes(jid) ? allowedGroups.filter((g) => g !== jid) : [...allowedGroups, jid]).join('\n'));

    const loadGroups = async () => {
        setGroupsError(null);
        try {
            setGroups(await http.get<GroupOption[]>(route('admin.whatsapp-settings.groups')));
        } catch (e) {
            setGroupsError(e instanceof Error ? e.message : String(e));
        }
    };

    const runTestReply = async () => {
        if (!question.trim() || replyLoading) return;
        setReplyLoading(true);
        setReply(null);
        try {
            setReply(await http.post<TestReply>(route('admin.whatsapp-settings.test-reply'), { question, mode }));
        } catch (e) {
            setReply({ text: null, tools: [], sources: [], handoff: false, web_mode: 'none', error: e instanceof Error ? e.message : String(e) });
        } finally {
            setReplyLoading(false);
        }
    };

    const num = (name: NumberKey, label: string, min: number, max: number, col = 'col-md-4') => (
        <div className={`${col} mb-3`}>
            <label className="form-label">{label}</label>
            <input
                type="number"
                className="form-control"
                name={name}
                id={name}
                value={data[name] ?? ''}
                min={min}
                max={max}
                onChange={(e) => setData(name, e.target.value === '' ? ('' as unknown as number) : Number(e.target.value))}
            />
            {errors[name] && <div className="text-danger small mt-1">{errors[name]}</div>}
        </div>
    );

    const toggle = (name: BoolKey, label: ReactNode) => (
        <div className="form-check form-switch">
            <input className="form-check-input" type="checkbox" name={name} id={name} value="1" checked={!!data[name]} onChange={(e) => setData(name, e.target.checked)} />
            <label className="form-check-label" htmlFor={name}>
                {label}
            </label>
        </div>
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.whatsapp-settings.update'), { preserveScroll: true });
    };

    const testConnection = async () => {
        if (test?.status === 'loading') return;
        setTest({ status: 'loading' });
        setShowTest(true);
        try {
            const res = await http.post<{ success?: boolean; message?: string }>(route('admin.whatsapp-settings.test-connection'));
            setTest({ status: 'done', success: !!res.success, message: res.message || (res.success ? 'تم الاتصال بنجاح!' : 'فشل الاتصال') });
        } catch (e) {
            // The endpoint answers 500 with {success:false, message} when the connection fails.
            const body = e instanceof HttpError && e.data && typeof e.data === 'object' ? (e.data as { message?: string }) : null;
            setTest(
                body?.message
                    ? { status: 'done', success: false, message: body.message }
                    : { status: 'done', success: false, message: 'حدث خطأ أثناء الاختبار: ' + (e instanceof Error ? e.message : String(e)) },
            );
        }
    };

    return (
        <>
            <PageHeader
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الإعدادات' }, { label: 'واتساب' }]}
                title="إعدادات WhatsApp"
                subtitle="الإعدادات العامة والرد التلقائي (المزود: Evolution API فقط)"
                actions={
                    <AppLink to="admin.evolution-api.settings.index" className="btn btn-outline-success">
                        <i className="ri-settings-3-line me-1" /> إعدادات اتصال Evolution API
                    </AppLink>
                }
            />

            <div className="row">
                <div className="col-xl-12">
                    <div className="card custom-card form-card">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-whatsapp-line me-1 text-primary" /> إعدادات WhatsApp
                            </h6>
                        </div>
                        <div className="card-body">
                            <div className="alert alert-info d-flex align-items-center gap-2 mb-4">
                                <i className="ri-information-line fs-18" />
                                <div>
                                    المزود الوحيد المدعوم هو <strong>Evolution API</strong>. لإدارة رابط السيرفر، مفتاح API، و Instance الافتراضي، انتقل إلى{' '}
                                    <AppLink to="admin.evolution-api.settings.index">إعدادات Evolution API</AppLink> أو{' '}
                                    <AppLink to="admin.evolution-api.instances.index">قائمة Instances</AppLink>.
                                </div>
                            </div>

                            <form onSubmit={submit} id="whatsapp-settings-form">
                                {/* General Settings */}
                                <SectionCard icon="ri-settings-3-line" title="الإعدادات العامة">
                                    <div className="col-md-6 mb-3">
                                        <label className="form-label">تفعيل WhatsApp</label>
                                        {toggle('whatsapp_enabled', 'تفعيل خدمة WhatsApp')}
                                    </div>
                                    {num('timeout', 'Timeout (بالثواني)', 1, 300, 'col-md-6')}
                                </SectionCard>

                                {/* Delay / Rate-limit Settings */}
                                <SectionCard icon="ri-timer-line" title="إعدادات التأخير والحدود">
                                    {num('delay_between_messages', 'تأخير بين الرسائل (ثانية)', 1, 60)}
                                    {num('delay_between_broadcasts', 'تأخير بين الرسائل الجماعية (ثانية)', 1, 60)}
                                    {num('max_messages_per_minute', 'أقصى عدد رسائل بالدقيقة', 1, 100)}
                                    <div className="col-md-4 mb-3">{toggle('random_delay_enabled', 'تفعيل تأخير عشوائي')}</div>
                                    {num('min_delay', 'أقل تأخير عشوائي (ثانية)', 0, 30)}
                                    {num('max_delay', 'أقصى تأخير عشوائي (ثانية)', 0, 30)}
                                </SectionCard>

                                {/* Auto Reply Settings */}
                                <SectionCard icon="ri-reply-line" title="إعدادات الرد التلقائي">
                                    <div className="col-md-6 mb-3">{toggle('auto_reply', <strong>تفعيل الرد التلقائي</strong>)}</div>

                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_use_ai', <strong>استخدام الذكاء الاصطناعي للرد</strong>)}
                                        <small className="text-muted">
                                            يعتمد على النموذج المضبوط في <AppLink to="admin.ai.settings.index">إعدادات الذكاء الاصطناعي</AppLink> وقاعدة المعرفة في{' '}
                                            <AppLink to="admin.bot-knowledge.domains.index">مجيب آلي</AppLink>.
                                        </small>
                                    </div>

                                    <div className="col-md-12 mb-3">
                                        <label className="form-label">رسالة الرد التلقائي (عند تعطيل الذكاء الاصطناعي)</label>
                                        <textarea
                                            className="form-control"
                                            name="auto_reply_message"
                                            id="auto_reply_message"
                                            rows={3}
                                            value={data.auto_reply_message ?? ''}
                                            onChange={(e) => setData('auto_reply_message', e.target.value)}
                                        />
                                        {errors.auto_reply_message && <div className="text-danger small mt-1">{errors.auto_reply_message}</div>}
                                    </div>

                                    <div className="col-md-12 mb-3">
                                        <label className="form-label">تعليمات إضافية للذكاء الاصطناعي (اختياري)</label>
                                        <textarea
                                            className="form-control"
                                            name="auto_reply_ai_system_prompt"
                                            id="auto_reply_ai_system_prompt"
                                            rows={3}
                                            placeholder="اتركه فارغاً لاستخدام التعليمات الافتراضية"
                                            value={data.auto_reply_ai_system_prompt ?? ''}
                                            onChange={(e) => setData('auto_reply_ai_system_prompt', e.target.value)}
                                        />
                                        <small className="text-muted">يُضاف فوق النطاقات والمواضيع المعرَّفة في «مجيب آلي».</small>
                                        {errors.auto_reply_ai_system_prompt && <div className="text-danger small mt-1">{errors.auto_reply_ai_system_prompt}</div>}
                                    </div>

                                    <div className="col-md-6 mb-3">
                                        <label className="form-label">Instance المخصص للرد التلقائي (اختياري)</label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            name="auto_reply_evolution_instance"
                                            value={data.auto_reply_evolution_instance ?? ''}
                                            onChange={(e) => setData('auto_reply_evolution_instance', e.target.value)}
                                            placeholder="اتركه فارغاً لاستخدام Instance الافتراضي"
                                        />
                                        {errors.auto_reply_evolution_instance && <div className="text-danger small mt-1">{errors.auto_reply_evolution_instance}</div>}
                                    </div>

                                    {num('auto_reply_initial_delay_min', 'تأخير أولي أدنى (ثانية)', 0, 60, 'col-md-3')}
                                    {num('auto_reply_initial_delay_max', 'تأخير أولي أقصى (ثانية)', 0, 60, 'col-md-3')}
                                    {num('auto_reply_typing_duration', 'مدة الكتابة (typing)', 0, 30, 'col-md-3')}
                                    {num('auto_reply_debounce_seconds', 'مهلة تجميع الرسائل (debounce)', 1, 120, 'col-md-3')}

                                    {num('auto_reply_max_chunks', 'أقصى عدد أجزاء للرد', 1, 10)}
                                    {num('auto_reply_chunk_max_chars', 'أقصى طول لكل جزء (حرف)', 50, 2000)}
                                    {num('auto_reply_contact_cooldown', 'فترة تهدئة لكل جهة اتصال (ثانية)', 0, 600)}

                                    <div className="col-md-6 mb-3">
                                        <label className="form-label">رقم اختبار الرد التلقائي (اختياري)</label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            name="auto_reply_test_phone"
                                            value={data.auto_reply_test_phone ?? ''}
                                            onChange={(e) => setData('auto_reply_test_phone', e.target.value)}
                                            placeholder="+9665xxxxxxxx"
                                        />
                                        {errors.auto_reply_test_phone && <div className="text-danger small mt-1">{errors.auto_reply_test_phone}</div>}
                                    </div>
                                </SectionCard>

                                {/* Private chats & groups */}
                                <SectionCard icon="ri-chat-smile-2-line" title="المحادثات الخاصة والمجموعات">
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_private_enabled', <strong>الرد في المحادثات الخاصة (خدمة العملاء)</strong>)}
                                        <small className="text-muted">يجيب من النطاقات والمواضيع والحقائق التسويقية ومصادر المعرفة.</small>
                                    </div>
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_groups_enabled', <strong>الرد في المجموعات (مساعد تقني)</strong>)}
                                        <small className="text-muted">يرد فقط عند الإشارة إلى الرقم (@) أو الرد على رسالة منه، ولا يذكر الأسعار أبداً.</small>
                                    </div>
                                    {data.auto_reply_groups_enabled && (
                                        <div className="col-md-12 mb-3">
                                            <div className="d-flex align-items-center justify-content-between mb-2">
                                                <label className="form-label mb-0">المجموعات المسموحة</label>
                                                <button type="button" className="btn btn-sm btn-outline-primary" onClick={loadGroups}>
                                                    <i className="ri-refresh-line me-1" /> جلب مجموعات الرقم
                                                </button>
                                            </div>
                                            {groupsError && <div className="alert alert-danger py-2 small">{groupsError}</div>}
                                            {groups && (
                                                <div className="role-check-grid mb-2">
                                                    {groups.map((g) => (
                                                        <label key={g.jid} className="role-check-chip">
                                                            <input type="checkbox" checked={allowedGroups.includes(g.jid)} onChange={() => toggleGroup(g.jid)} />
                                                            <span>
                                                                <i className="ri-group-line" /> {g.name} <small className="text-muted">({g.size})</small>
                                                            </span>
                                                        </label>
                                                    ))}
                                                    {groups.length === 0 && <span className="text-muted small">الرقم ليس عضواً في أي مجموعة.</span>}
                                                </div>
                                            )}
                                            <textarea
                                                className="form-control"
                                                rows={3}
                                                dir="ltr"
                                                placeholder="120363000000000000@g.us"
                                                value={data.auto_reply_allowed_groups}
                                                onChange={(e) => setData('auto_reply_allowed_groups', e.target.value)}
                                            />
                                            <small className="text-muted">معرّف مجموعة في كل سطر. اتركه فارغاً للسماح بكل المجموعات التي يُشار فيها إلى الرقم.</small>
                                        </div>
                                    )}
                                    {data.auto_reply_groups_enabled &&
                                        textarea('auto_reply_tech_system_prompt', 'تعليمات المساعد التقني (اختياري)', 3, 'اتركه فارغاً لاستخدام التعليمات الافتراضية للمساعد التقني.', 'أنت مساعد تقني لمجتمع ...')}
                                </SectionCard>

                                {/* Voice notes & images */}
                                <SectionCard icon="ri-mic-line" title="الرسائل الصوتية والصور">
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_voice_enabled', <strong>فهم الرسائل الصوتية</strong>)}
                                        <small className="text-muted">تُفرَّغ الرسالة الصوتية إلى نص (تفريغ الصوت لدى OpenAI) ثم يُجاب عليها كأنها مكتوبة.</small>
                                    </div>
                                    <div className="col-md-6 mb-3">
                                        {toggle('auto_reply_images_enabled', <strong>فهم الصور</strong>)}
                                        <small className="text-muted">تُرسَل الصورة مع تعليقها للنموذج (مثل لقطة شاشة لخطأ). يحتاج نموذجاً يدعم الصور.</small>
                                    </div>
                                    <div className="col-md-12">
                                        <small className="text-muted">الملفات الأكبر من 10 ميجابايت تُتجاهل، ويُطلب من المرسل كتابة سؤاله.</small>
                                    </div>
                                </SectionCard>

                                {/* Web search */}
                                <SectionCard icon="ri-global-line" title="البحث في الويب والمراجع">
                                    <div className="col-md-12 mb-3">
                                        {toggle('auto_reply_web_search_enabled', <strong>السماح بالبحث في الويب عند عدم كفاية المعرفة الداخلية</strong>)}
                                        <small className="text-muted">يُذكر رابط المصدر في آخر الرد. مع OpenAI / Anthropic / Gemini يُستخدم البحث المدمج لدى المزود.</small>
                                    </div>
                                    {data.auto_reply_web_search_enabled && (
                                        <>
                                            {textarea(
                                                'auto_reply_customer_web_domains',
                                                'مواقعنا الرسمية (للمحادثات الخاصة)',
                                                3,
                                                'نطاق في كل سطر. العملاء لا يُجابون إلا من هذه المواقع؛ إن تُركت فارغة لا يبحث المجيب في الويب للعملاء.',
                                                'example.com',
                                                'ltr',
                                            )}
                                            {textarea(
                                                'auto_reply_tech_web_domains',
                                                'مواقع التوثيق التقنية (للمجموعات)',
                                                3,
                                                'نطاق في كل سطر مثل laravel.com و php.net. اتركه فارغاً للبحث في الويب كله.',
                                                'laravel.com',
                                                'ltr',
                                            )}
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label">خدمة البحث البديلة (للمزودين بدون بحث مدمج مثل Groq)</label>
                                                <select className="form-select" value={data.auto_reply_search_provider} onChange={(e) => setData('auto_reply_search_provider', e.target.value as WhatsAppSettings['auto_reply_search_provider'])}>
                                                    <option value="none">بدون</option>
                                                    <option value="tavily">Tavily</option>
                                                    <option value="brave">Brave Search</option>
                                                </select>
                                            </div>
                                            {data.auto_reply_search_provider !== 'none' && (
                                                <div className="col-md-6 mb-3">
                                                    <label className="form-label">مفتاح خدمة البحث</label>
                                                    <input
                                                        type="password"
                                                        className="form-control"
                                                        dir="ltr"
                                                        autoComplete="off"
                                                        placeholder={hasSearchKey ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء عليه)' : 'tvly-...'}
                                                        value={data.auto_reply_search_api_key}
                                                        onChange={(e) => setData('auto_reply_search_api_key', e.target.value)}
                                                    />
                                                    {errors.auto_reply_search_api_key && <div className="text-danger small mt-1">{errors.auto_reply_search_api_key}</div>}
                                                </div>
                                            )}
                                        </>
                                    )}
                                </SectionCard>

                                {/* Handoff & memory */}
                                <SectionCard icon="ri-customer-service-2-line" title="التحويل للموظف والذاكرة">
                                    {textarea('auto_reply_handoff_message', 'رسالة التحويل للموظف', 2, 'تُرسل إذا تعذّر توليد الرد بعد طلب التحويل.')}
                                    {num('auto_reply_staff_pause_minutes', 'إيقاف المجيب بعد رد الموظف من الهاتف (دقيقة)', 1, 10080)}
                                    {num('auto_reply_handoff_max_hours', 'أقصى مدة انتظار الموظف بعد التحويل (ساعة)', 1, 720)}
                                    {num('auto_reply_history_messages', 'عدد الرسائل السابقة التي يتذكرها المجيب', 0, 40)}
                                    <div className="col-md-12">
                                        <small className="text-muted">
                                            المحادثات التي تنتظر موظفاً تظهر في <AppLink to="admin.whatsapp-chats.index">المحادثات المحوّلة</AppLink> وفي جرس الإشعارات.
                                        </small>
                                    </div>
                                </SectionCard>

                                {/* Action Buttons */}
                                <div className="d-flex justify-content-between flex-wrap gap-2 pt-2">
                                    <button type="button" className="btn btn-light border" id="test-connection-btn" onClick={testConnection} disabled={test?.status === 'loading'}>
                                        <i className="ri-plug-line me-1" /> اختبار اتصال Evolution
                                    </button>
                                    <button type="submit" className="btn btn-primary btn-wave" disabled={form.processing}>
                                        <i className="ri-save-line me-1" /> حفظ الإعدادات
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {/* Test reply (nothing is sent to WhatsApp) */}
                    <div className="card custom-card form-card mt-4">
                        <div className="card-header">
                            <h6 className="mb-0 fw-semibold fs-15">
                                <i className="ri-flask-line me-1 text-primary" /> اختبار الرد
                            </h6>
                        </div>
                        <div className="card-body">
                            <p className="text-muted fs-13">جرّب سؤالاً لترى رد المجيب والأدوات والمصادر التي استخدمها، دون إرسال أي رسالة. يستخدم الإعدادات المحفوظة.</p>
                            <div className="row g-2 align-items-end">
                                <div className="col-md-3">
                                    <label className="form-label">نوع المحادثة</label>
                                    <select className="form-select" value={mode} onChange={(e) => setMode(e.target.value as 'customer' | 'technical')}>
                                        <option value="customer">محادثة خاصة (خدمة عملاء)</option>
                                        <option value="technical">مجموعة (مساعد تقني)</option>
                                    </select>
                                </div>
                                <div className="col-md-7">
                                    <label className="form-label">السؤال</label>
                                    <input className="form-control" value={question} onChange={(e) => setQuestion(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), runTestReply())} placeholder="مثال: ما هي رسوم التسجيل؟" />
                                </div>
                                <div className="col-md-2 d-grid">
                                    <button type="button" className="btn btn-primary" onClick={runTestReply} disabled={replyLoading || !question.trim()}>
                                        {replyLoading ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="ri-send-plane-line me-1" />} اختبار
                                    </button>
                                </div>
                            </div>

                            {reply && (
                                <div className="mt-4">
                                    {reply.error && <div className="alert alert-danger">{reply.error}</div>}
                                    {reply.text && (
                                        <div className="alert alert-light border" style={{ whiteSpace: 'pre-wrap' }}>
                                            <i className="ri-robot-2-line text-primary me-1" />
                                            {reply.text}
                                        </div>
                                    )}
                                    <div className="d-flex flex-wrap gap-2 align-items-center">
                                        {reply.handoff && (
                                            <span className="badge-soft badge-soft-warning">
                                                <i className="ri-customer-service-2-line me-1" /> سيُحوَّل لموظف
                                            </span>
                                        )}
                                        <span className="badge-soft badge-soft-secondary">
                                            <i className="ri-global-line me-1" /> بحث الويب: {reply.web_mode === 'none' ? 'غير متاح' : reply.web_mode === 'native' ? 'مدمج لدى المزود' : reply.web_mode}
                                        </span>
                                        {reply.tools.map((t, i) => (
                                            <span key={i} className="badge-soft badge-soft-primary">
                                                <i className="ri-tools-line me-1" />
                                                {TOOL_LABELS[t.tool] ?? t.tool}
                                                {t.input && <>: {t.input}</>}
                                            </span>
                                        ))}
                                    </div>
                                    {reply.sources.length > 0 && (
                                        <ul className="mt-3 mb-0 small" dir="ltr">
                                            {reply.sources.map((s) => (
                                                <li key={s}>
                                                    <a href={s} target="_blank" rel="noopener">
                                                        {s}
                                                    </a>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Test Connection Modal */}
            <Modal show={showTest} onHide={() => setShowTest(false)} className="modal-user-action" aria-labelledby="testConnectionModalLabel">
                <Modal.Header closeButton closeLabel="إغلاق">
                    <Modal.Title as="h5" id="testConnectionModalLabel">
                        اختبار الاتصال
                    </Modal.Title>
                </Modal.Header>
                <Modal.Body>
                    <div id="test-connection-result">
                        {test?.status === 'loading' && (
                            <div className="text-center">
                                <div className="spinner-border text-primary" role="status">
                                    <span className="visually-hidden">جاري الاختبار...</span>
                                </div>
                                <p className="mt-2">جاري اختبار الاتصال...</p>
                            </div>
                        )}
                        {test?.status === 'done' && (
                            <div className={`alert alert-${test.success ? 'success' : 'danger'}`}>
                                <i className={`${test.success ? 'ri-check-line' : 'ri-error-warning-line'} me-2`} />
                                {test.message}
                            </div>
                        )}
                    </div>
                </Modal.Body>
                <Modal.Footer>
                    <button type="button" className="btn btn-secondary" id="close-test-modal-btn" onClick={() => setShowTest(false)}>
                        إغلاق
                    </button>
                </Modal.Footer>
            </Modal>
        </>
    );
}
