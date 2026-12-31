import { useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';
import Modal from 'react-bootstrap/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import { cx } from '@/lib/format';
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
    auto_reply_ai_model_id: string;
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
    auto_reply_general_knowledge_enabled: boolean;
    auto_reply_files_enabled: boolean;
    auto_reply_code_file_min_lines: number;
    auto_reply_tech_effort: 'default' | 'low' | 'medium' | 'high';
    auto_reply_welcome_enabled: boolean;
    auto_reply_welcome_message: string;
    auto_reply_welcome_after_days: number;
    auto_reply_menu_enabled: boolean;
    auto_reply_menu_items: string;
    auto_reply_hours_enabled: boolean;
    auto_reply_hours: { open: boolean; from: string; to: string }[];
    auto_reply_hours_timezone: string;
    auto_reply_hours_mode: 'always' | 'outside_only';
    auto_reply_offhours_message: string;
    auto_reply_followup_enabled: boolean;
    auto_reply_followup_days: number;
    auto_reply_followup_message: string;
}

const DAY_NAMES = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

const TIMEZONES = ['Asia/Damascus', 'Asia/Riyadh', 'Asia/Dubai', 'Asia/Baghdad', 'Asia/Amman', 'Asia/Beirut', 'Africa/Cairo', 'Europe/Istanbul', 'Africa/Casablanca', 'UTC'];

type TextKey = { [K in keyof WhatsAppSettings]: WhatsAppSettings[K] extends string ? K : never }[keyof WhatsAppSettings];

interface TestReply {
    text: string | null;
    tools: { tool: string; input: string; sources: string[] }[];
    sources: string[];
    handoff: boolean;
    web_mode: string;
    error: string | null;
    provider?: string | null;
    model?: string | null;
    parts?: { type: 'text' | 'document'; text: string; file_name?: string }[];
}

interface ReplyModel {
    id: string;
    name: string;
    provider: string;
    provider_label: string;
    model_key: string;
    has_key: boolean;
}

interface Props {
    settings: WhatsAppSettings;
    hasSearchKey: boolean;
    replyModels: ReplyModel[];
    defaultReplyModel: { provider_label: string; model_key: string };
    selectedReplyModelMissing: boolean;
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
/** Tabs of the page. `fields` tells which tab to open when saving finds an error. */
const TABS = [
    {
        id: 'basic',
        label: 'الأساسيات',
        icon: 'ri-settings-3-line',
        intro: 'تشغيل البوت، ومن يرد عليه، والنموذج الذي يكتب الردود. ابدأ من هنا.',
        fields: ['whatsapp_enabled', 'auto_reply', 'auto_reply_use_ai', 'auto_reply_ai_model_id', 'auto_reply_message', 'auto_reply_private_enabled', 'auto_reply_test_phone', 'auto_reply_evolution_instance'],
    },
    {
        id: 'answers',
        label: 'المعرفة والبحث',
        icon: 'ri-brain-line',
        intro: 'من أين يأتي البوت بالإجابة، وبأي أسلوب يتكلم. الترتيب: معلوماتكم أولاً، ثم الويب، ثم معرفة النموذج.',
        fields: ['auto_reply_ai_system_prompt', 'auto_reply_history_messages', 'auto_reply_general_knowledge_enabled', 'auto_reply_web_search_enabled', 'auto_reply_customer_web_domains', 'auto_reply_search_provider', 'auto_reply_search_api_key'],
    },
    {
        id: 'welcome',
        label: 'الترحيب والدوام',
        icon: 'ri-hand-heart-line',
        intro: 'ما يراه العميل في أول محادثة، وكيف يتصرف البوت داخل ساعات العمل وخارجها. للمحادثات الخاصة فقط.',
        fields: ['auto_reply_welcome_enabled', 'auto_reply_welcome_message', 'auto_reply_welcome_after_days', 'auto_reply_menu_enabled', 'auto_reply_menu_items', 'auto_reply_hours', 'auto_reply_offhours_message'],
    },
    {
        id: 'handoff',
        label: 'الموظف والمتابعة',
        icon: 'ri-customer-service-2-line',
        intro: 'ماذا يحدث عندما يطلب العميل موظفاً أو يرد عليه أحد من الفريق، ومتابعة من أبدى اهتماماً ثم صمت.',
        fields: ['auto_reply_handoff_message', 'auto_reply_staff_pause_minutes', 'auto_reply_handoff_max_hours', 'auto_reply_followup_enabled', 'auto_reply_followup_days', 'auto_reply_followup_message'],
    },
    {
        id: 'speed',
        label: 'السرعة وشكل الرد',
        icon: 'ri-timer-line',
        intro: 'متى يصل الرد وكيف يُقسَّم. الأرقام الأصغر تعني رداً أسرع، لكن السرعة الزائدة قد تعرّض الرقم للحظر من واتساب.',
        fields: ['auto_reply_debounce_seconds', 'auto_reply_initial_delay_min', 'auto_reply_initial_delay_max', 'auto_reply_typing_duration', 'auto_reply_contact_cooldown', 'delay_between_messages', 'random_delay_enabled', 'min_delay', 'max_delay', 'auto_reply_max_chunks', 'auto_reply_chunk_max_chars', 'auto_reply_code_file_min_lines'],
    },
    {
        id: 'media',
        label: 'الصوت والصور والملفات',
        icon: 'ri-image-line',
        intro: 'ما يستطيع البوت فهمه غير النص.',
        fields: ['auto_reply_voice_enabled', 'auto_reply_images_enabled', 'auto_reply_files_enabled'],
    },
    {
        id: 'groups',
        label: 'المجموعات',
        icon: 'ri-group-line',
        intro: 'مساعد تقني داخل المجموعات: يرد فقط عند الإشارة إلى الرقم (@) أو الرد على رسالة منه، ولا يذكر الأسعار أبداً.',
        fields: ['auto_reply_groups_enabled', 'auto_reply_allowed_groups', 'auto_reply_tech_web_domains', 'auto_reply_tech_effort', 'auto_reply_tech_system_prompt'],
    },
    { id: 'test', label: 'اختبار الرد', icon: 'ri-flask-line', intro: '', fields: [] },
] as const;

type TabId = (typeof TABS)[number]['id'];

const tabFromHash = (): TabId => TABS.find((t) => '#' + t.id === window.location.hash)?.id ?? 'basic';

const tabOfError = (errors: Record<string, string>): TabId | undefined =>
    TABS.find((t) => Object.keys(errors).some((key) => (t.fields as readonly string[]).includes(key.split('.')[0])))?.id;

function Section({ icon, title, text, children }: { icon: string; title: string; text?: ReactNode; children: ReactNode }) {
    return (
        <section className="border-top pt-4 mt-3">
            <h6 className="fw-semibold fs-15 mb-1">
                <i className={`${icon} me-1 text-primary`} /> {title}
            </h6>
            {text && <p className="text-muted fs-13 mb-3">{text}</p>}
            <div className="row mt-3">{children}</div>
        </section>
    );
}

const Hint = ({ children }: { children: ReactNode }) => <small className="text-muted d-block mt-1">{children}</small>;

export default function Settings({ settings, hasSearchKey, replyModels, defaultReplyModel, selectedReplyModelMissing }: Props) {
    // A deleted/disabled saved model is dropped so saving falls back to the default instead of failing validation.
    const form = useForm<WhatsAppSettings>({ ...settings, auto_reply_ai_model_id: selectedReplyModelMissing ? '' : settings.auto_reply_ai_model_id });
    const { data, setData, errors } = form;
    const [tab, setTab] = useState<TabId>(tabFromHash);
    const [test, setTest] = useState<TestState>(null);
    const [showTest, setShowTest] = useState(false);
    const [question, setQuestion] = useState('');
    const [mode, setMode] = useState<'customer' | 'technical'>('customer');
    const [reply, setReply] = useState<TestReply | null>(null);
    const [replyLoading, setReplyLoading] = useState(false);
    const [groups, setGroups] = useState<GroupOption[] | null>(null);
    const [groupsError, setGroupsError] = useState<string | null>(null);

    const active = TABS.find((t) => t.id === tab)!;
    const openTab = (id: TabId) => {
        setTab(id);
        // Keeps the open tab after a refresh, and makes it linkable (…/whatsapp-settings#answers).
        window.history.replaceState(window.history.state, '', '#' + id);
    };
    const hasError = (fields: readonly string[]) => Object.keys(errors).some((key) => fields.includes(key.split('.')[0]));

    const error = (name: keyof WhatsAppSettings) => errors[name] && <div className="text-danger small mt-1">{errors[name]}</div>;

    const textarea = (name: TextKey, label: ReactNode, rows: number, hint?: ReactNode, placeholder?: string, dir?: 'ltr') => (
        <div className="col-md-12 mb-4">
            <label className="form-label" htmlFor={name}>
                {label}
            </label>
            <textarea className="form-control" name={name} id={name} rows={rows} dir={dir} placeholder={placeholder} value={(data[name] as string) ?? ''} onChange={(e) => setData(name, e.target.value)} />
            {hint && <Hint>{hint}</Hint>}
            {error(name)}
        </div>
    );

    const input = (name: TextKey, label: string, hint: ReactNode, placeholder?: string) => (
        <div className="col-md-6 mb-4">
            <label className="form-label" htmlFor={name}>
                {label}
            </label>
            <input type="text" className="form-control" name={name} id={name} autoComplete="off" placeholder={placeholder} value={(data[name] as string) ?? ''} onChange={(e) => setData(name, e.target.value)} />
            <Hint>{hint}</Hint>
            {error(name)}
        </div>
    );

    const num = (name: NumberKey, label: string, unit: string, min: number, max: number, hint: ReactNode, col = 'col-md-6') => (
        <div className={`${col} mb-4`}>
            <label className="form-label" htmlFor={name}>
                {label}
            </label>
            <div className="input-group">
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
                <span className="input-group-text">{unit}</span>
            </div>
            <Hint>{hint}</Hint>
            {errors[name] && <div className="text-danger small mt-1">القيمة المسموحة من {min} إلى {max}.</div>}
        </div>
    );

    const toggle = (name: BoolKey, label: string, hint: ReactNode, col = 'col-md-6') => (
        <div className={`${col} mb-4`}>
            <div className="form-check form-switch">
                <input className="form-check-input" type="checkbox" name={name} id={name} value="1" checked={!!data[name]} onChange={(e) => setData(name, e.target.checked)} />
                <label className="form-check-label fw-semibold" htmlFor={name}>
                    {label}
                </label>
            </div>
            <Hint>{hint}</Hint>
            {error(name)}
        </div>
    );

    /** Seconds before the first message leaves, without the model's own time. */
    const speed = (() => {
        const seconds = (value: number) => Number(value) || 0;
        const fixed = Math.max(1, seconds(data.auto_reply_debounce_seconds)) + Math.max(1, seconds(data.auto_reply_typing_duration));
        const from = seconds(data.auto_reply_initial_delay_min);
        return { min: fixed + from, max: fixed + Math.max(from, seconds(data.auto_reply_initial_delay_max)) };
    })();

    const selectedModel = replyModels.find((m) => m.id === data.auto_reply_ai_model_id) ?? null;
    const modelsByProvider = replyModels.reduce<Record<string, ReplyModel[]>>((groups, m) => {
        (groups[m.provider_label] ??= []).push(m);
        return groups;
    }, {});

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

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.whatsapp-settings.update'), {
            preserveScroll: true,
            onSuccess: () => openTab(tab), // the redirect drops the #tab from the address
            // Show the tab that has the mistake, not a page that silently did not save.
            onError: (found) => {
                const target = tabOfError(found as Record<string, string>);
                if (target) openTab(target);
            },
        });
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
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'إعدادات البوت' }, { label: 'الرد التلقائي' }]}
                title="إعدادات الرد التلقائي"
                subtitle="كل ما يتحكم في رد البوت على واتساب، مع شرح لكل خيار"
                actions={
                    <AppLink to="admin.evolution-api.settings.index" className="btn btn-outline-success">
                        <i className="ri-settings-3-line me-1" /> إعدادات اتصال Evolution API
                    </AppLink>
                }
            />

            <div className="card custom-card form-card" style={{ overflow: 'visible' }}>
                <div className="card-body">
                    <ul className="nav nav-pills flex-wrap gap-1 mb-4 pb-3 border-bottom" role="tablist">
                        {TABS.map((t) => (
                            <li key={t.id} className="nav-item" role="presentation">
                                <button type="button" role="tab" id={`tab-${t.id}`} aria-selected={tab === t.id} aria-controls="settings-panel" className={cx('nav-link', tab === t.id && 'active')} onClick={() => openTab(t.id)}>
                                    <i className={`${t.icon} me-1`} /> {t.label}
                                    {hasError(t.fields) && <i className="ri-error-warning-fill text-danger ms-1" aria-label="فيه خطأ" />}
                                </button>
                            </li>
                        ))}
                    </ul>

                    {tab !== 'test' && (
                        <form onSubmit={submit} id="whatsapp-settings-form" noValidate>
                            <div id="settings-panel" role="tabpanel" aria-labelledby={`tab-${tab}`}>
                                <p className="text-muted mb-4">{active.intro}</p>

                                {tab === 'basic' && (
                                    <>
                                        {data.auto_reply && data.auto_reply_test_phone.trim() !== '' && (
                                            <div className="alert alert-warning">
                                                <i className="ri-flask-line me-1" /> <strong>وضع التجربة:</strong> يرد البوت على <span dir="ltr">{data.auto_reply_test_phone}</span> فقط، ويتجاهل كل من عداه. أفرغ «رقم الاختبار» ليرد على الجميع.
                                            </div>
                                        )}
                                        <div className="row">
                                            {toggle('whatsapp_enabled', 'تشغيل واتساب', 'المفتاح الرئيسي. إذا أوقفته لا يرد البوت على أحد، مهما كانت بقية الإعدادات.')}
                                            {toggle('auto_reply', 'الرد التلقائي', 'يرد البوت على الرسائل الواردة. إذا أوقفته تُحفظ الرسائل في اللوحة دون رد.')}
                                            {toggle('auto_reply_private_enabled', 'الرد في المحادثات الخاصة', 'الرد على من يراسل الرقم مباشرة. للرد في المجموعات افتح تبويب «المجموعات».')}
                                            {toggle(
                                                'auto_reply_use_ai',
                                                'الرد بالذكاء الاصطناعي',
                                                <>يكتب النموذج رداً على كل سؤال. إذا أوقفته تُرسل الرسالة الثابتة أدناه نفسها لكل من يكتب.</>,
                                            )}

                                            {input(
                                                'auto_reply_test_phone',
                                                'رقم الاختبار',
                                                'ما دام الحقل معبّأً يرد البوت على هذا الرقم فقط. اكتبه برمز الدولة، وافصل بين الأرقام بفاصلة. اكتب الرقم الذي تُرسل منه، لا رقم البوت. اتركه فارغاً للرد على الجميع.',
                                                '+963xxxxxxxxx',
                                            )}

                                            {input(
                                                'auto_reply_evolution_instance',
                                                'رقم البوت (Instance)',
                                                <>
                                                    اسم الرقم الذي يرد منه البوت، كما يظهر في <AppLink to="admin.evolution-api.instances.index">الأرقام</AppLink>. اتركه فارغاً لاستخدام الرقم الافتراضي.
                                                </>,
                                                'الرقم الافتراضي',
                                            )}

                                            {data.auto_reply_use_ai && (
                                                <div className="col-md-12 mb-4">
                                                    <label className="form-label" htmlFor="auto_reply_ai_model_id">
                                                        نموذج الردود
                                                    </label>
                                                    <select className="form-select" id="auto_reply_ai_model_id" name="auto_reply_ai_model_id" value={selectedModel ? data.auto_reply_ai_model_id : ''} onChange={(e) => setData('auto_reply_ai_model_id', e.target.value)}>
                                                        <option value="">
                                                            الافتراضي العام ({defaultReplyModel.provider_label} — {defaultReplyModel.model_key})
                                                        </option>
                                                        {Object.entries(modelsByProvider).map(([label, models]) => (
                                                            <optgroup key={label} label={label}>
                                                                {models.map((m) => (
                                                                    <option key={m.id} value={m.id}>
                                                                        {m.name} ({m.model_key}){m.has_key ? '' : ' — بدون مفتاح API'}
                                                                    </option>
                                                                ))}
                                                            </optgroup>
                                                        ))}
                                                    </select>
                                                    <Hint>
                                                        «العقل» الذي يكتب الردود في المحادثات الخاصة والمجموعات. النموذج الأقوى أدق وأعلى تكلفة. لإضافة نموذج: <AppLink to="admin.ai.models.index">النماذج</AppLink>، ولإضافة مفتاح:{' '}
                                                        <AppLink to="admin.ai.settings.index">مزودو الذكاء الاصطناعي</AppLink>.
                                                    </Hint>
                                                    {selectedReplyModelMissing && !selectedModel && (
                                                        <div className="alert alert-warning py-2 small mt-2 mb-0">
                                                            <i className="ri-error-warning-line me-1" /> النموذج المحفوظ سابقاً حُذف أو عُطّل، فالمجيب يستخدم الآن النموذج الافتراضي العام.
                                                        </div>
                                                    )}
                                                    {selectedModel && !selectedModel.has_key && (
                                                        <div className="alert alert-warning py-2 small mt-2 mb-0">
                                                            <i className="ri-key-2-line me-1" /> لا يوجد مفتاح API لمزود {selectedModel.provider_label}، فستفشل الردود. أضف المفتاح في <AppLink to="admin.ai.settings.index">مزودو الذكاء الاصطناعي</AppLink>.
                                                        </div>
                                                    )}
                                                    {error('auto_reply_ai_model_id')}
                                                </div>
                                            )}

                                            {textarea('auto_reply_message', 'الرسالة الثابتة', 2, 'تُرسل عند إيقاف الذكاء الاصطناعي، أو إذا تعذّر على النموذج كتابة رد (مثل انتهاء الرصيد).')}
                                        </div>
                                    </>
                                )}

                                {tab === 'answers' && (
                                    <>
                                        <div className="row">
                                            {toggle(
                                                'auto_reply_general_knowledge_enabled',
                                                'الإجابة عن الأسئلة العامة',
                                                'إذا لم يجد الجواب في معلوماتكم، يجيب من معرفته بدل الاعتذار. لا يُفترض أن يخترع أسعاركم أو خدماتكم، بل يعرض التحويل لموظف. أوقفه ليجيب من معلوماتكم فقط.',
                                            )}
                                            {num('auto_reply_history_messages', 'ذاكرة المحادثة', 'رسالة', 0, 40, 'كم رسالة سابقة يتذكرها ليفهم الأسئلة المتتابعة مثل «وكم سعره؟». الرقم الأكبر يعني فهماً أفضل وتكلفة أعلى. 0 يعني أن كل رسالة مستقلة.')}
                                            {textarea(
                                                'auto_reply_ai_system_prompt',
                                                'تعليمات البوت (اختياري)',
                                                5,
                                                'عرّف البوت بشركتك واكتب له الأسلوب الذي تريده. تحل هذه التعليمات محل الأسلوب الافتراضي، وتبقى قواعد الأمان (عدم اختراع الأسعار مثلاً) سارية. اتركها فارغة للأسلوب الافتراضي.',
                                                'أنت مساعد شركة ... المتخصصة في ... تكلم بلهجة ودودة ومختصرة، واختم بعرض المساعدة.',
                                            )}
                                        </div>

                                        <Section
                                            icon="ri-book-open-line"
                                            title="معلوماتكم"
                                            text={
                                                <>
                                                    يبحث البوت أولاً في <AppLink to="admin.bot-knowledge.documents.index">المستندات</AppLink> و<AppLink to="admin.bot-knowledge.sources.index">مصادر المعرفة</AppLink> و<AppLink to="admin.bot-knowledge.marketing-facts.index">الحقائق التسويقية</AppLink>. تُضاف من صفحاتها، ولا تحتاج إلى إعداد هنا.
                                                </>
                                            }
                                        >
                                            {null}
                                        </Section>

                                        <Section icon="ri-global-line" title="البحث في الويب" text="للأخبار وآخر الإصدارات والتوثيق البرمجي، أي ما قد تكون معرفة النموذج به قديمة.">
                                            {toggle('auto_reply_web_search_enabled', 'السماح بالبحث في الويب', 'يبحث عندما لا تكفي معلوماتكم، ويُطلب منه ذكر رابط المصدر. نماذج OpenAI وAnthropic وGemini تبحث بنفسها، أما غيرها (مثل Groq) فتحتاج إلى خدمة بحث.', 'col-md-12')}
                                            {data.auto_reply_web_search_enabled && (
                                                <>
                                                    <div className="col-md-6 mb-4">
                                                        <label className="form-label" htmlFor="auto_reply_search_provider">
                                                            خدمة البحث
                                                        </label>
                                                        <select id="auto_reply_search_provider" name="auto_reply_search_provider" className="form-select" value={data.auto_reply_search_provider} onChange={(e) => setData('auto_reply_search_provider', e.target.value as WhatsAppSettings['auto_reply_search_provider'])}>
                                                            <option value="none">بدون</option>
                                                            <option value="tavily">Tavily</option>
                                                            <option value="brave">Brave Search</option>
                                                        </select>
                                                        <Hint>مطلوبة مع Groq وأمثاله. «بدون» تعني أن هذه النماذج لن تبحث في الويب.</Hint>
                                                    </div>
                                                    {data.auto_reply_search_provider !== 'none' && (
                                                        <div className="col-md-6 mb-4">
                                                            <label className="form-label" htmlFor="auto_reply_search_api_key">
                                                                مفتاح خدمة البحث
                                                            </label>
                                                            <input
                                                                type="password"
                                                                className="form-control"
                                                                id="auto_reply_search_api_key"
                                                                name="auto_reply_search_api_key"
                                                                dir="ltr"
                                                                autoComplete="new-password"
                                                                placeholder={hasSearchKey ? '•••••••• (محفوظ)' : data.auto_reply_search_provider === 'tavily' ? 'tvly-...' : 'BSA...'}
                                                                value={data.auto_reply_search_api_key}
                                                                onChange={(e) => setData('auto_reply_search_api_key', e.target.value)}
                                                            />
                                                            <Hint>{hasSearchKey ? 'المفتاح محفوظ ومشفّر. اترك الحقل فارغاً للإبقاء عليه.' : 'تنشئه من حسابك في موقع الخدمة، ويُحفظ مشفّراً.'}</Hint>
                                                            {error('auto_reply_search_api_key')}
                                                        </div>
                                                    )}
                                                    {textarea(
                                                        'auto_reply_customer_web_domains',
                                                        'البحث في مواقع محددة فقط (اختياري)',
                                                        3,
                                                        'موقع في كل سطر. إذا كتبت مواقع فلن يبحث في غيرها. اتركه فارغاً للبحث في الويب كله (بشرط تفعيل «الإجابة عن الأسئلة العامة»). للمحادثات الخاصة فقط.',
                                                        'laravel.com\nphp.net',
                                                        'ltr',
                                                    )}
                                                </>
                                            )}
                                        </Section>
                                    </>
                                )}

                                {tab === 'welcome' && (
                                    <>
                                        <div className="row">
                                            {toggle('auto_reply_welcome_enabled', 'رسالة ترحيب', 'تُرسل في أول محادثة، أو عند عودة العميل بعد انقطاع. إذا كانت رسالته تحية فقط يكتفي البوت بالترحيب.')}
                                            {data.auto_reply_welcome_enabled && num('auto_reply_welcome_after_days', 'إعادة الترحيب بعد انقطاع', 'يوم', 1, 365, 'إذا عاد العميل بعد هذه المدة يُرحَّب به من جديد.')}
                                            {data.auto_reply_welcome_enabled && textarea('auto_reply_welcome_message', 'نص الترحيب', 3, 'اذكر اسم شركتك وما يستطيع البوت المساعدة فيه.')}
                                        </div>

                                        <Section icon="ri-list-ordered" title="قائمة المواضيع">
                                            {toggle(
                                                'auto_reply_menu_enabled',
                                                'عرض قائمة مرقّمة',
                                                'تظهر مع الترحيب. يرد العميل برقم فيجيبه البوت عن الموضوع، ويرسل «0» أو «القائمة» لعرضها مجدداً. هي نصية لأن أزرار واتساب لا تعمل بشكل موثوق عبر Evolution.',
                                                'col-md-12',
                                            )}
                                            {data.auto_reply_menu_enabled && textarea('auto_reply_menu_items', 'المواضيع', 5, 'موضوع في كل سطر، حتى 9 مواضيع.', 'التسجيل والقبول\nالرسوم والأقساط\nالدعم التقني\nالتحدث مع موظف')}
                                        </Section>

                                        <Section icon="ri-time-line" title="ساعات عمل الفريق">
                                            {toggle('auto_reply_hours_enabled', 'تحديد ساعات العمل', 'خارج الدوام لا يَعِد البوت برد سريع، ويخبر العميل متى يعود الفريق عند طلب موظف.', 'col-md-12')}
                                            {data.auto_reply_hours_enabled && (
                                                <>
                                                <div className="col-md-6 mb-3">
                                                    <label className="form-label" htmlFor="auto_reply_hours_mode">
                                                        دور البوت
                                                    </label>
                                                    <select
                                                        id="auto_reply_hours_mode"
                                                        className="form-select"
                                                        value={data.auto_reply_hours_mode}
                                                        onChange={(e) => setData('auto_reply_hours_mode', e.target.value as WhatsAppSettings['auto_reply_hours_mode'])}
                                                    >
                                                        <option value="always">يرد طوال الوقت (ساعات العمل تؤثر على التحويل فقط)</option>
                                                        <option value="outside_only">يرد خارج الدوام فقط (الفريق يرد أثناء الدوام)</option>
                                                    </select>
                                                </div>
                                                <div className="col-md-6 mb-3">
                                                    <label className="form-label" htmlFor="auto_reply_hours_timezone">
                                                        المنطقة الزمنية
                                                    </label>
                                                    <select id="auto_reply_hours_timezone" className="form-select" dir="ltr" value={data.auto_reply_hours_timezone} onChange={(e) => setData('auto_reply_hours_timezone', e.target.value)}>
                                                        {[...new Set([data.auto_reply_hours_timezone, ...TIMEZONES])].map((tz) => (
                                                            <option key={tz} value={tz}>
                                                                {tz}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                                <div className="col-md-12 mb-3">
                                                    <div className="table-responsive">
                                                        <table className="table table-sm align-middle mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th>اليوم</th>
                                                                    <th>دوام</th>
                                                                    <th>من</th>
                                                                    <th>إلى</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                {data.auto_reply_hours.map((day, i) => {
                                                                    const setDay = (patch: Partial<typeof day>) =>
                                                                        setData(
                                                                            'auto_reply_hours',
                                                                            data.auto_reply_hours.map((d, j) => (j === i ? { ...d, ...patch } : d)),
                                                                        );
                                                                    const error = (errors as Record<string, string>)[`auto_reply_hours.${i}.to`];
                                                                    return (
                                                                        <tr key={i}>
                                                                            <td className="fw-medium">{DAY_NAMES[i]}</td>
                                                                            <td>
                                                                                <div className="form-check form-switch mb-0">
                                                                                    <input className="form-check-input" type="checkbox" aria-label={`دوام ${DAY_NAMES[i]}`} checked={day.open} onChange={(e) => setDay({ open: e.target.checked })} />
                                                                                </div>
                                                                            </td>
                                                                            <td>
                                                                                <input type="time" className="form-control form-control-sm" aria-label={`من ${DAY_NAMES[i]}`} disabled={!day.open} value={day.from} onChange={(e) => setDay({ from: e.target.value })} />
                                                                            </td>
                                                                            <td>
                                                                                <input type="time" className={`form-control form-control-sm${error ? ' is-invalid' : ''}`} aria-label={`إلى ${DAY_NAMES[i]}`} disabled={!day.open} value={day.to} onChange={(e) => setDay({ to: e.target.value })} />
                                                                                {error && <div className="invalid-feedback">{error}</div>}
                                                                            </td>
                                                                        </tr>
                                                                    );
                                                                })}
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                    {textarea(
                                                        'auto_reply_offhours_message',
                                                        'رسالة التحويل خارج الدوام',
                                                        2,
                                                        <>
                                                            البديل عن «رسالة التحويل للموظف» خارج الدوام. <code>{'{next_opening}'}</code> يُستبدل بموعد عودة الفريق (مثل «غداً الساعة 09:00»).
                                                        </>,
                                                    )}
                                                </>
                                            )}
                                        </Section>
                                    </>
                                )}

                                {tab === 'handoff' && (
                                    <>
                                        <div className="alert alert-light border">
                                            <i className="ri-information-line me-1" /> عندما يطلب العميل موظفاً تظهر محادثته في <AppLink to="admin.whatsapp-chats.index">المحادثات المحوّلة</AppLink> وفي جرس الإشعارات، ويواصل البوت الرد على أسئلته حتى يرد أحد من الفريق.
                                        </div>
                                        <div className="row">
                                            {num('auto_reply_staff_pause_minutes', 'سكوت البوت بعد رد الموظف', 'دقيقة', 1, 10080, 'عندما يرد أحد من الهاتف أو اللوحة يسكت البوت في تلك المحادثة هذه المدة، حتى لا يتكلما معاً. كل رد جديد يبدأ المدة من جديد.')}
                                            {num('auto_reply_handoff_max_hours', 'البقاء في قائمة الانتظار', 'ساعة', 1, 720, 'كم تبقى المحادثة ظاهرة ضمن «تنتظر موظفاً» إذا لم يرد أحد. لا تؤثر على رد البوت.')}
                                            {textarea('auto_reply_handoff_message', 'رسالة التحويل للموظف', 2, 'عادةً يكتب البوت رسالة التحويل بنفسه. تُستخدم هذه إذا حوّل المحادثة ولم يكتب شيئاً.')}
                                        </div>

                                        <Section icon="ri-user-follow-line" title="متابعة العملاء المحتملين">
                                            {toggle(
                                                'auto_reply_followup_enabled',
                                                'رسالة متابعة لمن صمت بعد اهتمامه',
                                                <>
                                                    تُرسل مرة واحدة فقط لعميل حالته «جديد» في <AppLink to="admin.whatsapp-leads.index">العملاء المحتملون</AppLink>، بين 10:00 و20:00. لا تُرسل إن ردّ عليه موظف. رسالة واحدة عمداً حتى لا يُعدّ الرقم مزعجاً.
                                                </>,
                                                'col-md-12',
                                            )}
                                            {data.auto_reply_followup_enabled && (
                                                <>
                                                    {num('auto_reply_followup_days', 'موعد المتابعة', 'يوم', 1, 30, 'كم يوماً بعد آخر رسالة في المحادثة.')}
                                                    {textarea(
                                                        'auto_reply_followup_message',
                                                        'نص المتابعة',
                                                        2,
                                                        <>
                                                            <code>{'{name}'}</code> يُستبدل باسم العميل، و<code>{'{interest}'}</code> بما يهتم به.
                                                        </>,
                                                    )}
                                                </>
                                            )}
                                        </Section>
                                    </>
                                )}

                                {tab === 'speed' && (
                                    <>
                                        <div className="alert alert-light border">
                                            <i className="ri-timer-flash-line me-1" /> بالقيم الحالية يصل الرد بعد نحو <strong>{speed.min === speed.max ? speed.min : `${speed.min} إلى ${speed.max}`} ثانية</strong> من آخر رسالة للعميل، إضافة إلى وقت تفكير النموذج.
                                        </div>
                                        <div className="row">
                                            {num('auto_reply_debounce_seconds', 'انتظار اكتمال رسائل العميل', 'ثانية', 1, 120, 'كثيرون يكتبون سؤالهم على عدة رسائل. ينتظر البوت هذه المدة بعد آخر رسالة ثم يرد عليها كلها مرة واحدة. لرد أسرع: 3.')}
                                            {num('auto_reply_typing_duration', 'ظهور «يكتب الآن…»', 'ثانية', 0, 30, 'المدة التي يظهر فيها المؤشر قبل كل رسالة. أقل مدة فعلية ثانية واحدة.')}
                                            {num('auto_reply_initial_delay_min', 'التأخير الأولي: من', 'ثانية', 0, 60, 'يختار البوت مدة عشوائية بين القيمتين قبل أن يبدأ، ليبدو الرد طبيعياً.')}
                                            {num('auto_reply_initial_delay_max', 'التأخير الأولي: إلى', 'ثانية', 0, 60, 'يجب ألا تقل عن القيمة الأولى. لرد أسرع: من 0 إلى 1.')}
                                            {num('auto_reply_contact_cooldown', 'التهدئة بين ردّين', 'ثانية', 0, 600, 'أقل مدة بين ردّين للعميل نفسه. لا يضيع سؤاله خلالها، بل يُجاب بعد انتهائها.')}
                                        </div>

                                        <Section icon="ri-shield-check-line" title="حماية الرقم من الحظر" text="فاصل بين كل رسالة وأخرى تخرج من النظام، لكل العملاء معاً. يشمل ردود البوت والرسائل الجماعية. لا تُنقصه كثيراً.">
                                            {num('delay_between_messages', 'الفاصل بين الرسائل', 'ثانية', 1, 60, 'أقل مدة بين رسالتين مرسلتين.')}
                                            {toggle('random_delay_enabled', 'إضافة وقت عشوائي', 'يضيف مدة متغيرة إلى الفاصل، فلا يبدو الإرسال آلياً.')}
                                            {data.random_delay_enabled && num('min_delay', 'الوقت العشوائي: من', 'ثانية', 0, 30, 'أقل مدة تُضاف إلى الفاصل.')}
                                            {data.random_delay_enabled && num('max_delay', 'الوقت العشوائي: إلى', 'ثانية', 0, 30, 'أكبر مدة تُضاف. يجب ألا تقل عن القيمة الأولى.')}
                                        </Section>

                                        <Section icon="ri-layout-row-line" title="تقسيم الردود الطويلة" text="لا يُحذف شيء من الرد: ما يزيد عن الحدود يُرسل كملف.">
                                            {num('auto_reply_max_chunks', 'أقصى عدد رسائل للرد الواحد', 'رسالة', 1, 10, 'ما يزيد عن هذا العدد يُرسل في ملف answer.md.')}
                                            {num('auto_reply_chunk_max_chars', 'أقصى طول للرسالة', 'حرف', 50, 2000, 'الرد الأطول يُقسَّم إلى أكثر من رسالة.')}
                                            {num('auto_reply_code_file_min_lines', 'إرسال الكود كملف ابتداءً من', 'سطر', 5, 200, 'الكود الأطول من ذلك يُرسل ملفاً جاهزاً (مثل solution.php) بدل نص في المحادثة.')}
                                        </Section>
                                    </>
                                )}

                                {tab === 'media' && (
                                    <div className="row">
                                        {toggle('auto_reply_voice_enabled', 'فهم الرسائل الصوتية', 'تُحوَّل إلى نص ثم يُجاب عليها كأنها مكتوبة. يحتاج إلى مفتاح OpenAI حتى لو كان نموذج الردود من مزود آخر.', 'col-md-12')}
                                        {toggle('auto_reply_images_enabled', 'فهم الصور', 'تُرسل الصورة إلى النموذج مع تعليقها، مثل لقطة شاشة لخطأ. يحتاج إلى نموذج يرى الصور، ونموذج GPT-OSS على Groq لا يراها.', 'col-md-12')}
                                        {toggle('auto_reply_files_enabled', 'فهم الملفات', 'ملفات الكود والنصوص (مثل ‎.php و‎.py و‎.txt) تُقرأ كنص، وPDF يُرسل إلى النموذج إن كان يدعمه. ملفات Word والملفات المضغوطة غير مدعومة.', 'col-md-12')}
                                        <div className="col-md-12">
                                            <Hint>الملفات الأكبر من 10 ميجابايت تُتجاهل، ويُطلب من المرسل كتابة سؤاله.</Hint>
                                        </div>
                                    </div>
                                )}

                                {tab === 'groups' && (
                                    <div className="row">
                                        {toggle('auto_reply_groups_enabled', 'الرد في المجموعات', 'يعمل كمساعد تقني، ويستخدم من مصادر المعرفة ما كان جمهوره «تقني» أو «الكل».', 'col-md-12')}
                                        {data.auto_reply_groups_enabled && (
                                            <>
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
                                                {data.auto_reply_web_search_enabled &&
                                                    textarea('auto_reply_tech_web_domains', 'مواقع البحث للمجموعات (اختياري)', 3, 'موقع في كل سطر. إذا كتبت مواقع فلن يبحث في غيرها. اتركه فارغاً للبحث في الويب كله.', 'laravel.com\nphp.net', 'ltr')}
                                                {textarea('auto_reply_tech_system_prompt', 'تعليمات المساعد التقني (اختياري)', 4, 'أسلوب البوت داخل المجموعات. اتركها فارغة للتعليمات الافتراضية.', 'أنت مساعد تقني لمجتمع ...')}
                                        {selectedModel?.provider === 'anthropic' && (
                                            <div className="col-md-6 mb-3">
                                                <label className="form-label" htmlFor="auto_reply_tech_effort">
                                                    عمق التفكير للمساعد التقني (Claude)
                                                </label>
                                                <select
                                                    className="form-select"
                                                    id="auto_reply_tech_effort"
                                                    value={data.auto_reply_tech_effort}
                                                    onChange={(e) => setData('auto_reply_tech_effort', e.target.value as WhatsAppSettings['auto_reply_tech_effort'])}
                                                >
                                                    <option value="high">عالٍ — أدق للأخطاء البرمجية (أبطأ وأعلى تكلفة)</option>
                                                    <option value="medium">متوسط</option>
                                                    <option value="low">منخفض — أسرع وأرخص</option>
                                                    <option value="default">افتراضي النموذج</option>
                                                </select>
                                                <small className="text-muted">يُطبَّق على أسئلة المجموعات فقط، ومع نماذج Claude الحديثة فقط.</small>
                                                {errors.auto_reply_tech_effort && <div className="text-danger small mt-1">{errors.auto_reply_tech_effort}</div>}
                                            </div>
                                        )}
                                            </>
                                        )}
                                    </div>
                                )}
                            </div>

                            <div className="d-flex align-items-center flex-wrap gap-2 border-top pt-3 pb-2 mt-3 position-sticky bottom-0" style={{ zIndex: 2, background: 'var(--custom-white)' }}>
                                <button type="submit" className="btn btn-primary btn-wave" disabled={form.processing}>
                                    {form.processing ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="ri-save-line me-1" />} حفظ الإعدادات
                                </button>
                                {form.isDirty && (
                                    <span className="text-warning small">
                                        <i className="ri-error-warning-line me-1" /> لديك تغييرات غير محفوظة. الحفظ يشمل كل التبويبات.
                                    </span>
                                )}
                                {tab === 'basic' && (
                                    <button type="button" className="btn btn-light border ms-auto" id="test-connection-btn" onClick={testConnection} disabled={test?.status === 'loading'}>
                                        <i className="ri-plug-line me-1" /> اختبار اتصال Evolution
                                    </button>
                                )}
                            </div>
                        </form>
                    )}

                    {/* Test reply (nothing is sent to WhatsApp) */}
                    {tab === 'test' && (
                        <div id="settings-panel" role="tabpanel" aria-labelledby="tab-test">
                            {form.isDirty && (
                                <div className="alert alert-warning py-2 small">
                                    <i className="ri-error-warning-line me-1" /> لديك تغييرات غير محفوظة، ولن تظهر في الاختبار قبل حفظها.
                                </div>
                            )}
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
                                    {reply.parts && reply.parts.length > 0
                                        ? reply.parts.map((part, i) =>
                                              part.type === 'document' ? (
                                                  <details key={i} className="alert alert-light border">
                                                      <summary>
                                                          <i className="ri-file-code-line text-primary me-1" /> ملف: <strong dir="ltr">{part.file_name}</strong>
                                                      </summary>
                                                      <pre className="mb-0 mt-2 small" dir="ltr" style={{ whiteSpace: 'pre-wrap' }}>
                                                          {part.text}
                                                      </pre>
                                                  </details>
                                              ) : (
                                                  <div key={i} className="alert alert-light border" style={{ whiteSpace: 'pre-wrap' }}>
                                                      <i className="ri-robot-2-line text-primary me-1" />
                                                      <small className="text-muted me-1">رسالة {i + 1}</small>
                                                      <br />
                                                      {part.text}
                                                  </div>
                                              ),
                                          )
                                        : reply.text && (
                                              <div className="alert alert-light border" style={{ whiteSpace: 'pre-wrap' }}>
                                                  <i className="ri-robot-2-line text-primary me-1" />
                                                  {reply.text}
                                              </div>
                                          )}
                                    <div className="d-flex flex-wrap gap-2 align-items-center">
                                        {reply.model && (
                                            <span className="badge-soft badge-soft-info" dir="ltr">
                                                <i className="ri-cpu-line me-1" /> {reply.provider} / {reply.model}
                                            </span>
                                        )}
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
                    )}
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
