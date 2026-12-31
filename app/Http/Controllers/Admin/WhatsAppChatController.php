<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLead;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoResponder\AutoResponderSender;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * WhatsApp conversations that need the team: waiting for a staff member (handoff),
 * paused because staff replied from the phone, or paused by hand.
 */
class WhatsAppChatController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->input('filter', 'paused');

        $chats = WhatsAppChat::query()
            ->when($filter === 'handoff', fn ($q) => $q->awaitingHuman())
            ->when($filter === 'paused', fn ($q) => $q->where('bot_paused_until', '>', now()))
            ->when($request->input('query'), fn ($q, $s) => $q->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('chat_jid', 'like', "%{$s}%")))
            ->orderByRaw('handoff_requested_at IS NULL')
            ->latest('last_message_at')
            ->paginate(20)
            ->withQueryString()
            ->through(function (WhatsAppChat $chat) {
                $last = $chat->messages()->whereNotNull('body')->latest('id')->first();

                return [
                    'id' => $chat->id,
                    'title' => $chat->title ?: $chat->chat_jid,
                    'chat_jid' => $chat->chat_jid,
                    'phone' => $chat->is_group ? null : WhatsAppLead::phoneFromJid($chat->chat_jid),
                    'is_group' => $chat->is_group,
                    'awaiting_human' => $chat->isAwaitingHuman(),
                    'paused' => $chat->isBotPaused(),
                    'paused_reason' => $chat->isBotPaused() || $chat->isAwaitingHuman() ? $chat->paused_reason : null,
                    'paused_until' => $chat->bot_paused_until?->locale('ar')->diffForHumans(),
                    'handoff_reason' => $chat->handoff_reason,
                    'handoff_at' => $chat->handoff_requested_at?->locale('ar')->diffForHumans(),
                    'last_message' => $last ? mb_substr((string) $last->body, 0, 120) : null,
                    'last_from_bot' => $last?->source === WhatsAppMessage::SOURCE_BOT,
                    'last_message_at' => $chat->last_message_at?->locale('ar')->diffForHumans(),
                ];
            });

        return Inertia::render('WhatsApp/Chats', [
            'chats' => $chats,
            'filters' => ['filter' => $filter, 'query' => $request->input('query', '')],
            'stats' => [
                'handoff' => WhatsAppChat::awaitingHuman()->count(),
                'paused' => WhatsAppChat::where('bot_paused_until', '>', now())->where('paused_reason', '!=', WhatsAppChat::PAUSE_HANDOFF)->count(),
                'total' => WhatsAppChat::count(),
            ],
        ]);
    }

    /**
     * Live inbox: chat list + the selected conversation (polled by the page with partial reloads).
     */
    public function inbox(Request $request): Response
    {
        $search = trim((string) $request->input('query', ''));
        $filter = $request->input('filter', 'all');
        $selectedId = (int) $request->input('chat');

        $chats = WhatsAppChat::query()
            ->when($filter === 'handoff', fn ($q) => $q->awaitingHuman())
            ->when($filter === 'private', fn ($q) => $q->where('is_group', false))
            ->when($filter === 'groups', fn ($q) => $q->where('is_group', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('chat_jid', 'like', "%{$search}%")))
            ->whereNotNull('last_message_at')
            ->latest('last_message_at')
            ->limit(60)
            ->get()
            ->map(function (WhatsAppChat $chat) {
                $last = $chat->messages()->latest('id')->first();

                return [
                    'id' => $chat->id,
                    'title' => $chat->title ?: $this->jidLabel($chat->chat_jid),
                    'is_group' => $chat->is_group,
                    'awaiting_human' => $chat->isAwaitingHuman(),
                    'paused' => $chat->isBotPaused(),
                    'last_message' => $last ? mb_substr((string) ($last->body ?: $this->typeLabel($last->type)), 0, 80) : null,
                    'last_outbound' => $last?->direction === WhatsAppMessage::DIRECTION_OUTBOUND,
                    'last_at' => $chat->last_message_at?->locale('ar')->shortRelativeDiffForHumans(),
                ];
            });

        $selected = $selectedId ? WhatsAppChat::find($selectedId) : null;

        return Inertia::render('WhatsApp/Inbox', [
            'chats' => $chats,
            'filters' => ['query' => $search, 'filter' => $filter],
            'selected' => $selected ? [
                'id' => $selected->id,
                'title' => $selected->title ?: $this->jidLabel($selected->chat_jid),
                'chat_jid' => $selected->chat_jid,
                'phone' => $selected->is_group ? null : WhatsAppLead::phoneFromJid($selected->chat_jid),
                'is_group' => $selected->is_group,
                'awaiting_human' => $selected->isAwaitingHuman(),
                'paused' => $selected->isBotPaused(),
                'paused_reason' => $selected->isBotPaused() ? $selected->paused_reason : null,
                'paused_until' => $selected->bot_paused_until?->locale('ar')->diffForHumans(),
                'handoff_reason' => $selected->isAwaitingHuman() ? $selected->handoff_reason : null,
            ] : null,
            'messages' => $selected ? $selected->messages()->latest('id')->limit(80)->get()->reverse()->values()->map(fn (WhatsAppMessage $m) => [
                'id' => $m->id,
                'outbound' => $m->direction === WhatsAppMessage::DIRECTION_OUTBOUND,
                'source' => $m->source,
                'sender_name' => $m->sender_name,
                'body' => $m->body,
                'type' => $m->type,
                'transcribed' => ($m->payload['transcript'] ?? '') !== '',
                'status' => $m->status,
                'time' => $m->created_at?->format('H:i'),
                'day' => $m->created_at?->locale('ar')->translatedFormat('j F Y'),
            ]) : [],
        ]);
    }

    /**
     * A staff member replies from the dashboard: sent from the support number, and the bot steps aside.
     */
    public function send(Request $request, WhatsAppChat $chat, AutoResponderSender $sender, WhatsAppAutoReplyService $autoReply, WhatsAppSettingsService $settings): RedirectResponse
    {
        $text = trim((string) $request->validate(['body' => 'required|string|max:4000'])['body']);
        $config = $settings->getAutoReplySettings();
        $instance = $chat->instance_name ?: $autoReply->resolveSupportInstance($config);

        if ($instance === '') {
            return back()->with('error', 'لم يُحدَّد رقم الدعم (Instance) في إعدادات واتساب.');
        }

        try {
            $sender->sendText($instance, $chat, $text, null, WhatsAppMessage::SOURCE_STAFF);
        } catch (\Throwable $e) {
            return back()->with('error', 'تعذّر إرسال الرسالة: '.$e->getMessage());
        }

        if (! $chat->is_group) {
            $chat->update([
                'bot_paused_until' => now()->addMinutes((int) ($config['auto_reply_staff_pause_minutes'] ?? 60)),
                'paused_reason' => WhatsAppChat::PAUSE_STAFF,
                'handoff_requested_at' => null,
                'handoff_reason' => null,
            ]);
        }

        return back();
    }

    private function jidLabel(string $jid): string
    {
        return str_ends_with($jid, '@g.us') ? 'مجموعة' : '+'.preg_replace('/\D/', '', explode('@', $jid)[0]);
    }

    private function typeLabel(?string $type): string
    {
        return ['audio' => '🎤 رسالة صوتية', 'image' => '📷 صورة', 'video' => '🎬 فيديو', 'document' => '📄 ملف', 'sticker' => 'ملصق', 'location' => '📍 موقع'][$type] ?? 'رسالة';
    }

    public function resume(WhatsAppChat $chat): RedirectResponse
    {
        $chat->resumeBot();

        return back()->with('success', 'تمت إعادة تفعيل المجيب الآلي في هذه المحادثة.');
    }

    public function pause(Request $request, WhatsAppChat $chat): RedirectResponse
    {
        $hours = (int) $request->validate(['hours' => 'required|integer|min:1|max:720'])['hours'];
        $chat->pause(WhatsAppChat::PAUSE_MANUAL, now()->addHours($hours));

        return back()->with('success', 'تم إيقاف المجيب الآلي في هذه المحادثة.');
    }
}
