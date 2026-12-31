import { router, useForm } from '@inertiajs/react';
import { Fragment, useEffect, useRef, type FormEvent } from 'react';
import PageHeader from '@/Components/ui/PageHeader';
import Avatar from '@/Components/ui/Avatar';
import ConfirmModal from '@/Components/ui/ConfirmModal';
import { EmptyState } from '@/Components/ui/Cards';
import { useConfirmAction } from '@/hooks/useConfirmAction';
import { useFilters } from '@/hooks/useFilters';
import { cx } from '@/lib/format';

interface ChatItem {
    id: number;
    title: string;
    is_group: boolean;
    awaiting_human: boolean;
    paused: boolean;
    last_message: string | null;
    last_outbound: boolean;
    last_at: string | null;
}

interface SelectedChat {
    id: number;
    title: string;
    chat_jid: string;
    phone: string | null;
    is_group: boolean;
    awaiting_human: boolean;
    paused: boolean;
    paused_reason: 'staff' | 'handoff' | 'manual' | null;
    paused_until: string | null;
    handoff_reason: string | null;
}

interface Message {
    id: number;
    outbound: boolean;
    source: 'contact' | 'bot' | 'api' | 'phone' | 'staff' | null;
    sender_name: string | null;
    body: string | null;
    type: string;
    transcribed: boolean;
    status: string;
    time: string | null;
    day: string | null;
}

interface Props {
    chats: ChatItem[];
    filters: { query: string; filter: string };
    selected: SelectedChat | null;
    messages: Message[];
}

const POLL_MS = 5000;

const SOURCE_LABEL: Record<string, { label: string; icon: string }> = {
    bot: { label: 'المجيب الآلي', icon: 'ri-robot-2-line' },
    staff: { label: 'الفريق (اللوحة)', icon: 'ri-user-voice-line' },
    phone: { label: 'الفريق (الهاتف)', icon: 'ri-smartphone-line' },
    api: { label: 'إرسال من النظام', icon: 'ri-send-plane-line' },
};

const TYPE_LABEL: Record<string, string> = { audio: '🎤 رسالة صوتية', image: '📷 صورة', video: '🎬 فيديو', document: '📄 ملف', sticker: 'ملصق', location: '📍 موقع' };

export default function Inbox({ chats, filters, selected, messages }: Props) {
    const { values, set } = useFilters('admin.whatsapp-chats.inbox', { query: filters.query ?? '', filter: filters.filter ?? 'all', chat: selected ? String(selected.id) : '' });
    const form = useForm({ body: '' });
    const resume = useConfirmAction<SelectedChat>();
    const bodyRef = useRef<HTMLDivElement>(null);
    const lastId = messages.at(-1)?.id;

    // Live updates: refresh only the list and the open conversation.
    useEffect(() => {
        const timer = setInterval(() => {
            if (!document.hidden) router.reload({ only: ['chats', 'messages', 'selected', 'awaitingHuman'] });
        }, POLL_MS);
        return () => clearInterval(timer);
    }, []);

    // Keep the newest message in view.
    useEffect(() => {
        bodyRef.current?.scrollTo({ top: bodyRef.current.scrollHeight });
    }, [lastId, selected?.id]);

    const open = (id: number) => set('chat', String(id));

    const send = (e: FormEvent) => {
        e.preventDefault();
        if (!selected || !form.data.body.trim()) return;
        form.post(route('admin.whatsapp-chats.send', selected.id), {
            preserveScroll: true,
            only: ['chats', 'messages', 'selected', 'flash'],
            onSuccess: () => form.reset('body'),
        });
    };

    return (
        <>
            <PageHeader
                title="صندوق المحادثات"
                subtitle="تابع محادثات واتساب مباشرة ورد من اللوحة — عند ردّك يتوقف المجيب الآلي في المحادثة مؤقتاً"
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'واتساب' }, { label: 'صندوق المحادثات' }]}
            />

            <div className="row">
                {/* Chat list */}
                <div className="col-xl-4 col-lg-5">
                    <div className="card custom-card overflow-hidden">
                        <div className="card-header d-block">
                            <div className="search-input-wrap mb-2">
                                <i className="ri-search-line" />
                                <input type="search" className="form-control" placeholder="ابحث بالاسم أو الرقم..." value={values.query} onChange={(e) => set('query', e.target.value, true)} />
                            </div>
                            <div className="btn-group w-100" role="group">
                                {[
                                    ['all', 'الكل'],
                                    ['handoff', 'تنتظر موظفاً'],
                                    ['private', 'خاص'],
                                    ['groups', 'مجموعات'],
                                ].map(([key, label]) => (
                                    <button key={key} type="button" className={cx('btn btn-sm', values.filter === key ? 'btn-primary' : 'btn-light')} onClick={() => set('filter', key)}>
                                        {label}
                                    </button>
                                ))}
                            </div>
                        </div>
                        <div className="main-chat-list" style={{ height: 'calc(100vh - 330px)', minHeight: 420 }}>
                            {chats.length === 0 && <p className="text-muted text-center p-4 mb-0">لا توجد محادثات.</p>}
                            {chats.map((c, i) => (
                                <a
                                    key={c.id}
                                    href="#"
                                    onClick={(e) => (e.preventDefault(), open(c.id))}
                                    className={cx('media d-flex text-reset', selected?.id === c.id && 'selected', c.awaiting_human && 'new')}
                                >
                                    <div className="main-img-user">
                                        <Avatar name={c.is_group ? 'م' : c.title.replace('+', '')} alt={i % 2 === 1} />
                                    </div>
                                    <div className="media-body flex-grow-1 overflow-hidden">
                                        <div className="media-contact-name">
                                            <span className="text-truncate">
                                                {c.is_group && <i className="ri-group-line me-1 text-muted" />}
                                                {c.title}
                                            </span>
                                            <span>{c.last_at}</span>
                                        </div>
                                        <p className="text-truncate">
                                            {c.last_outbound && <i className="ri-reply-line me-1" />}
                                            {c.last_message ?? '—'}
                                        </p>
                                        {c.awaiting_human && (
                                            <span className="badge-soft badge-soft-warning mt-1 d-inline-block">
                                                <i className="ri-customer-service-2-line me-1" />
                                                ينتظر موظفاً
                                            </span>
                                        )}
                                        {!c.awaiting_human && c.paused && (
                                            <span className="badge-soft badge-soft-info mt-1 d-inline-block">
                                                <i className="ri-pause-circle-line me-1" />
                                                المجيب متوقف
                                            </span>
                                        )}
                                    </div>
                                </a>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Conversation */}
                <div className="col-xl-8 col-lg-7">
                    <div className="card custom-card overflow-hidden">
                        {!selected ? (
                            <div className="card-body">
                                <EmptyState icon="ri-chat-3-line" title="اختر محادثة" text="اختر محادثة من القائمة لعرض الرسائل والرد عليها." />
                            </div>
                        ) : (
                            <>
                                <div className="main-chat-header">
                                    <div className="main-img-user">
                                        <Avatar name={selected.is_group ? 'م' : selected.title.replace('+', '')} />
                                    </div>
                                    <div className="ms-2">
                                        <h6 className="mb-0 fw-semibold">{selected.title}</h6>
                                        <small className="text-muted" dir="ltr">
                                            {selected.is_group ? 'مجموعة' : selected.phone ? '+' + selected.phone : selected.chat_jid}
                                        </small>
                                    </div>
                                    <div className="ms-auto d-flex align-items-center gap-2">
                                        {selected.paused ? (
                                            <>
                                                <span className="badge-soft badge-soft-info">
                                                    <i className="ri-pause-circle-line me-1" />
                                                    المجيب متوقف{selected.paused_until && <> — يعود {selected.paused_until}</>}
                                                </span>
                                                <button type="button" className="btn btn-sm btn-success" onClick={() => resume.open(selected)} disabled={resume.processing}>
                                                    <i className="ri-play-circle-line me-1" /> أعد تفعيل المجيب
                                                </button>
                                            </>
                                        ) : (
                                            <span className="badge-soft badge-soft-success">
                                                <i className="ri-robot-2-line me-1" /> المجيب يعمل
                                            </span>
                                        )}
                                        {selected.phone && (
                                            <a className="btn btn-sm btn-light border" href={`https://wa.me/${selected.phone}`} target="_blank" rel="noopener" title="فتح في واتساب">
                                                <i className="ri-whatsapp-line text-success" />
                                            </a>
                                        )}
                                    </div>
                                </div>

                                {selected.handoff_reason && (
                                    <div className="alert alert-warning border-0 rounded-0 mb-0 py-2 d-flex align-items-center flex-wrap gap-2">
                                        <span>
                                            <i className="ri-customer-service-2-line me-1" /> طلب التحدث مع موظف: {selected.handoff_reason}
                                        </span>
                                        {!selected.paused && (
                                            <button type="button" className="btn btn-sm btn-light border ms-auto" onClick={() => resume.open(selected)} disabled={resume.processing}>
                                                <i className="ri-check-line me-1" /> إنهاء الانتظار
                                            </button>
                                        )}
                                    </div>
                                )}

                                <div className="main-chat-body" ref={bodyRef} style={{ height: 'calc(100vh - 420px)', minHeight: 360, overflowY: 'auto' }}>
                                    <div className="content-inner">
                                        {messages.length === 0 && <p className="text-muted text-center">لا توجد رسائل بعد.</p>}
                                        {messages.map((m, i) => {
                                            const newDay = i === 0 || messages[i - 1].day !== m.day;
                                            const by = m.outbound ? SOURCE_LABEL[m.source ?? 'api'] : null;

                                            return (
                                                <Fragment key={m.id}>
                                                    {newDay && (
                                                        <label className="main-chat-time">
                                                            <span>{m.day}</span>
                                                        </label>
                                                    )}
                                                    <div className={cx('media', m.outbound && 'flex-row-reverse')}>
                                                        <div className="media-body">
                                                            {selected.is_group && !m.outbound && m.sender_name && <small className="text-primary fw-semibold mb-1">{m.sender_name}</small>}
                                                            <div className="main-msg-wrapper" style={{ whiteSpace: 'pre-wrap' }}>
                                                                {m.type !== 'text' && <span className="d-block small opacity-75">{TYPE_LABEL[m.type] ?? m.type}{m.transcribed && ' — تفريغ نصي:'}</span>}
                                                                {m.body}
                                                            </div>
                                                            <div>
                                                                <span>{m.time}</span>
                                                                {by && (
                                                                    <span className="ms-2">
                                                                        <i className={`${by.icon} me-1`} />
                                                                        {by.label}
                                                                    </span>
                                                                )}
                                                                {m.status === 'failed' && <span className="ms-2 text-danger">فشل الإرسال</span>}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </Fragment>
                                            );
                                        })}
                                    </div>
                                </div>

                                <form className="main-chat-footer" onSubmit={send}>
                                    <input
                                        className="form-control"
                                        placeholder={selected.is_group ? 'اكتب رسالة للمجموعة...' : 'اكتب ردك... (سيتوقف المجيب الآلي مؤقتاً)'}
                                        value={form.data.body}
                                        onChange={(e) => form.setData('body', e.target.value)}
                                        disabled={form.processing}
                                    />
                                    <button type="submit" className="btn btn-primary btn-sm" disabled={form.processing || !form.data.body.trim()}>
                                        {form.processing ? <span className="spinner-border spinner-border-sm" /> : <i className="ri-send-plane-2-line" />}
                                    </button>
                                </form>
                                {form.errors.body && <div className="text-danger small px-3 pb-2">{form.errors.body}</div>}
                            </>
                        )}
                    </div>
                </div>
            </div>

            <ConfirmModal
                show={!!resume.target}
                onHide={resume.close}
                onConfirm={() => resume.run('post', route('admin.whatsapp-chats.resume', resume.target!.id))}
                processing={resume.processing}
                variant="success"
                icon="ri-play-circle-line"
                title={resume.target?.paused ? 'إعادة تفعيل المجيب الآلي' : 'إنهاء انتظار الموظف'}
                message={resume.target?.paused ? 'سيعود المجيب للرد على الرسائل الجديدة في هذه المحادثة.' : 'ستُزال المحادثة من قائمة الانتظار، ويواصل المجيب الرد.'}
                subject={resume.target?.title}
                confirmText={resume.target?.paused ? 'نعم، أعد التفعيل' : 'نعم، أنهِ الانتظار'}
            />
        </>
    );
}
