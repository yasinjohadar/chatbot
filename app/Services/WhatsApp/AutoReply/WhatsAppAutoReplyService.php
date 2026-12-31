<?php

namespace App\Services\WhatsApp\AutoReply;

use App\Jobs\ProcessWhatsAppAutoReplyJob;
use App\Models\EvolutionInstance;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\AutoResponder\AssistantRunner;
use App\Services\WhatsApp\AutoResponder\AutoResponderSender;
use App\Services\WhatsApp\AutoResponder\BotIdentity;
use App\Services\WhatsApp\AutoResponder\BotRunRecorder;
use App\Services\WhatsApp\AutoResponder\InboundMedia;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;

/**
 * Professional WhatsApp auto-responder.
 *
 * - Private chats: customer-service assistant (knowledge base, marketing facts, official sites, handoff).
 * - Groups: technical assistant, only when the bot is @mentioned or someone replies to one of its messages.
 * - The bot stays quiet while paused (staff typed on the phone, or a handoff is pending).
 *
 * Messages are debounced per conversation (per chat, and per member in groups) before one reply is sent.
 */
class WhatsAppAutoReplyService
{
    private const BUFFER_PREFIX = 'auto_reply_buffer:';

    private const RUN_AT_PREFIX = 'auto_reply_run_at:';

    private const COOLDOWN_PREFIX = 'auto_reply_cooldown:';

    private const MEDIA_ONLY_REPLY = 'شكراً لرسالتك، أرسل سؤالك كتابةً من فضلك حتى نتمكن من مساعدتك.';

    private const UNSUPPORTED_FILE_REPLY = 'لا أستطيع قراءة هذا النوع من الملفات. أرسل الكود أو الخطأ كنص، أو الملف بصيغة PDF أو نصية (مثل .txt أو .php أو .log).';

    /** Question assumed when a file is sent without a caption. */
    private const FILE_ONLY_QUESTION = 'ما المشكلة في هذا الملف (الكود أو الخطأ)، وكيف أصلحها؟';

    public function __construct(
        private WhatsAppSettingsService $settingsService,
        private WhatsAppAutoReplyHumanizer $humanizer,
        private WhatsAppReplyComposer $composer,
        private BotRunRecorder $runs,
        private ConversationOpener $opener,
        private AssistantRunner $assistant,
        private AutoResponderSender $sender,
        private BotIdentity $bot,
        private InboundMedia $media,
    ) {}

    /**
     * Queue a debounced reply for an inbound message if the bot should answer it.
     */
    public function scheduleForReply(WhatsAppMessage $message): void
    {
        $message->loadMissing(['contact', 'chat']);
        $settings = $this->settingsService->getAutoReplySettings();

        if (! $this->passesInboundGate($message, $settings)) {
            return;
        }

        $key = self::conversationKey($message);
        $buffer = Cache::get(self::BUFFER_PREFIX.$key, []);
        $buffer[] = $message->id;
        Cache::put(self::BUFFER_PREFIX.$key, array_values(array_unique($buffer)), now()->addMinutes(10));

        $debounce = max(1, (int) ($settings['auto_reply_debounce_seconds'] ?? 8));
        $runAt = now()->addSeconds($debounce);
        Cache::put(self::RUN_AT_PREFIX.$key, $runAt->timestamp, $runAt->copy()->addMinutes(10));

        ProcessWhatsAppAutoReplyJob::dispatch($key)->delay($runAt);

        Log::channel('whatsapp')->info('AutoReply: debounced job scheduled', ['conversation' => $key, 'message_id' => $message->id]);
    }

    /** "chatId" for private chats, "chatId:senderJid" in groups (each member gets their own answer). */
    public static function conversationKey(WhatsAppMessage $message): string
    {
        return $message->is_group ? $message->chat_id.':'.$message->sender_jid : (string) $message->chat_id;
    }

    public function secondsUntilAutoReplyReady(string $conversationKey): int
    {
        return max(0, (int) Cache::get(self::RUN_AT_PREFIX.$conversationKey, 0) - time());
    }

    public function shouldDeferAutoReply(string $conversationKey): bool
    {
        return $this->secondsUntilAutoReplyReady($conversationKey) > 0;
    }

    /**
     * Answer the buffered messages of one conversation (called from the job).
     */
    public function processConversation(string $conversationKey): void
    {
        $settings = $this->settingsService->getAutoReplySettings();
        $messageIds = Cache::pull(self::BUFFER_PREFIX.$conversationKey, []);
        Cache::forget(self::RUN_AT_PREFIX.$conversationKey);

        if ($messageIds === [] || Cache::has(self::COOLDOWN_PREFIX.$conversationKey)) {
            return;
        }

        $messages = WhatsAppMessage::query()->with(['contact', 'chat'])->whereIn('id', $messageIds)
            ->where('direction', WhatsAppMessage::DIRECTION_INBOUND)->orderBy('id')->get();
        $last = $messages->last();
        $chat = $last?->chat;

        // Re-check: staff may have stepped in, or settings changed, during the debounce window.
        if (! $last || ! $chat || ! $this->passesInboundGate($last, $settings)) {
            return;
        }

        $instance = $this->resolveSupportInstance($settings);
        $this->sender->markRead($instance, $chat, $messages);

        $initialDelay = $this->humanizer->randomInitialDelaySeconds(
            (int) ($settings['auto_reply_initial_delay_min'] ?? 2),
            (int) ($settings['auto_reply_initial_delay_max'] ?? 5),
        );
        if ($initialDelay > 0) {
            sleep($initialDelay);
        }

        // Private chats: welcome / menu may fully answer a greeting or "0".
        if (! $chat->is_group && $this->openConversation($chat, $messages, $settings, $instance)) {
            $this->startCooldown($conversationKey, $settings);

            return;
        }

        [$replyText, $run] = $this->composeReply($chat, $messages, $settings, $instance);
        if ($replyText === null) {
            return;
        }

        $parts = $this->composer->compose(
            $replyText,
            (int) ($settings['auto_reply_chunk_max_chars'] ?? 1500),
            (int) ($settings['auto_reply_max_chunks'] ?? 6),
            (int) ($settings['auto_reply_code_file_min_lines'] ?? 25),
        );
        $typingMs = $this->humanizer->typingDelayMs((int) ($settings['auto_reply_typing_duration'] ?? 3));

        foreach ($parts as $i => $part) {
            $this->sender->typing($instance, $chat, $typingMs);
            // In groups, only the first part quotes the question and mentions the asker.
            $part->isDocument()
                ? $this->sender->sendDocument($instance, $chat, (string) $part->fileName, $part->text, $last, $run?->id)
                : $this->sender->sendText($instance, $chat, $part->text, $i === 0 ? $last : null, botRunId: $run?->id);
        }

        $this->startCooldown($conversationKey, $settings);

        Log::channel('whatsapp')->info('AutoReply: sent', ['conversation' => $conversationKey, 'parts' => count($parts), 'group' => $chat->is_group]);
    }

    /** The handoff message; outside working hours it says when the team is back. */
    public static function handoffMessage(array $settings): ?string
    {
        if (($settings['auto_reply_hours_enabled'] ?? false)) {
            $hours = BusinessHours::fromSettings($settings);
            if (! $hours->isOpen()) {
                $next = $hours->describeNextOpening() ?? 'في أقرب وقت';

                return trim(str_replace('{next_opening}', $next, (string) ($settings['auto_reply_offhours_message'] ?? ''))) ?: null;
            }
        }

        return trim((string) ($settings['auto_reply_handoff_message'] ?? '')) ?: null;
    }

    private function startCooldown(string $conversationKey, array $settings): void
    {
        Cache::put(self::COOLDOWN_PREFIX.$conversationKey, 1, now()->addSeconds(max(1, (int) ($settings['auto_reply_contact_cooldown'] ?? 45))));
    }

    /**
     * Welcome on a new conversation and the numbered menu. Returns true when nothing is left
     * to answer (a bare greeting after the welcome, or a request to see the menu).
     *
     * @param  Collection<int, WhatsAppMessage>  $messages
     */
    private function openConversation(WhatsAppChat $chat, Collection $messages, array $settings, string $instance): bool
    {
        $text = $messages->pluck('body')->map(fn ($b) => trim((string) $b))->filter()->implode("\n");
        $typingMs = $this->humanizer->typingDelayMs((int) ($settings['auto_reply_typing_duration'] ?? 3));

        if ($this->opener->asksForMenu($text, $settings)) {
            $this->sender->typing($instance, $chat, $typingMs);
            $this->sender->sendText($instance, $chat, $this->opener->menuText($settings));

            return true;
        }

        if (! ($settings['auto_reply_welcome_enabled'] ?? false)
            || ! $this->opener->isNewConversation($chat, $messages, (int) ($settings['auto_reply_welcome_after_days'] ?? 30))) {
            return false;
        }

        $welcome = $this->opener->welcomeText($settings);
        if ($welcome !== '') {
            $this->sender->typing($instance, $chat, $typingMs);
            $this->sender->sendText($instance, $chat, $welcome);
        }

        return $this->opener->isOnlyGreeting($text);
    }

    /**
     * @param  Collection<int, WhatsAppMessage>  $messages
     * @return array{0: ?string, 1: ?WhatsAppBotRun} the text to send (null = stay silent) and the logged AI run
     */
    private function composeReply(WhatsAppChat $chat, Collection $messages, array $settings, string $instance): array
    {
        $fallback = trim((string) ($settings['auto_reply_message'] ?? '')) ?: 'شكراً لك، تم استلام رسالتك. سنرد عليك قريباً.';
        $useAi = (bool) ($settings['auto_reply_use_ai'] ?? false);

        [$question, $attachments] = $useAi ? $this->understand($messages, $settings, $instance) : [
            $messages->pluck('body')->map(fn ($b) => trim((string) $b))->filter()->implode("\n"),
            [],
        ];

        if ($question === '' && $attachments === []) {
            // Media we could not understand: politely ask for text in private chats; stay silent in groups.
            $unsupportedFile = $messages->contains(fn (WhatsAppMessage $m) => $m->type === WhatsAppMessage::TYPE_DOCUMENT);

            return [$chat->is_group ? null : ($unsupportedFile ? self::UNSUPPORTED_FILE_REPLY : self::MEDIA_ONLY_REPLY), null];
        }

        if (! $useAi) {
            return [$chat->is_group ? null : $fallback, null];
        }

        if ($question === '') {
            $question = 'أرسل المستخدم صورة بدون تعليق. صف ما فيها باختصار إن كان له علاقة بخدماتنا أو بسؤال تقني، واسأله كيف يمكنك المساعدة.';
        }

        // A bare number answers the menu: ask about that topic.
        if (! $chat->is_group && ($choice = $this->opener->menuChoice($question, $settings)) !== null) {
            $question = $choice;
        }

        $mode = $chat->is_group ? AssistantRunner::MODE_TECHNICAL : AssistantRunner::MODE_CUSTOMER;
        $question = $chat->is_group ? $this->withoutBotMention($question) : $question;
        $reply = $this->assistant->reply($mode, $question, $this->history($chat, $messages, $settings), $settings, $chat, $attachments, $this->previousQuestion($chat, $messages));
        $run = $this->runs->record($chat, $messages->last(), $mode, $question, $reply);

        if ($reply->text !== null) {
            return [$reply->text, $run];
        }

        if ($reply->handoffRequested()) {
            return [self::handoffMessage($settings) ?? $fallback, $run];
        }

        // AI failure: a generic acknowledgement in private chats, silence in groups.
        return [$chat->is_group ? null : $fallback, $run];
    }

    /**
     * Turn the buffered messages into the question text + attachments:
     * voice notes are transcribed, images are attached (their caption stays in the text).
     *
     * @param  Collection<int, WhatsAppMessage>  $messages
     * @return array{0: string, 1: array}
     */
    private function understand(Collection $messages, array $settings, string $instance): array
    {
        $texts = [];
        $files = [];
        $attachments = [];

        foreach ($messages as $message) {
            $body = trim((string) $message->body);

            if ($message->type === 'audio' && $body === '' && ($settings['auto_reply_voice_enabled'] ?? true)) {
                $body = (string) $this->media->transcribe($message, $instance);
            } elseif ($message->type === 'image' && ($settings['auto_reply_images_enabled'] ?? true)) {
                if ($image = $this->media->imageAttachment($message, $instance)) {
                    $attachments[] = $image;
                }
            } elseif ($message->type === WhatsAppMessage::TYPE_DOCUMENT && ($settings['auto_reply_files_enabled'] ?? true)) {
                // A caption that only mentions the bot is not a question.
                $body = trim(preg_replace('/@\d{6,}/u', '', $body) ?? $body);
                $file = $this->media->document($message, $instance);
                if ($file['kind'] === 'text') {
                    $files[] = $file['text'];
                } elseif ($file['kind'] === 'pdf') {
                    $attachments[] = $file['attachment'];
                    $files[] = '📎 أرسل المستخدم ملف PDF مرفقاً: '.$file['name'];
                } elseif ($body !== '') {
                    // A question came with a file we cannot read: let the assistant say so.
                    $files[] = '📎 أرسل المستخدم ملفاً لا يمكن قراءته ('.$file['name'].'). اطلب منه إرسال محتواه كنص أو بصيغة PDF.';
                }
            }

            if ($body !== '') {
                $texts[] = $body;
            }
        }

        // A file sent without a caption: assume "what is wrong and how do I fix it?".
        if ($files !== [] && $texts === []) {
            $texts[] = self::FILE_ONLY_QUESTION;
        }

        return [implode("\n", [...$texts, ...$files]), $attachments];
    }

    /**
     * Previous turns of the conversation for the assistant's memory.
     *
     * @param  Collection<int, WhatsAppMessage>  $current
     * @return array<int, UserMessage|AssistantMessage>
     */
    private function history(WhatsAppChat $chat, Collection $current, array $settings): array
    {
        $limit = (int) ($settings['auto_reply_history_messages'] ?? 12);
        if ($limit === 0) {
            return [];
        }

        return WhatsAppMessage::query()
            ->where('chat_id', $chat->id)
            ->where('id', '<', $current->first()->id)
            ->whereNotNull('body')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(function (WhatsAppMessage $m) use ($chat) {
                if ($m->direction === WhatsAppMessage::DIRECTION_OUTBOUND) {
                    return new AssistantMessage($m->type === WhatsAppMessage::TYPE_DOCUMENT
                        ? '(أُرسل الملف '.$m->body.')'
                        : (string) $m->body);
                }

                // Groups: keep who said what.
                return new UserMessage($chat->is_group ? ($m->sender_name ?: 'عضو').': '.$m->body : (string) $m->body);
            })
            ->values()
            ->all();
    }

    /**
     * The asker's previous text message in this chat (in groups: from the same member), so a
     * follow-up like "and in Laravel 11?" is searched together with what it follows up on.
     *
     * @param  Collection<int, WhatsAppMessage>  $current
     */
    private function previousQuestion(WhatsAppChat $chat, Collection $current): ?string
    {
        $previous = WhatsAppMessage::query()
            ->where('chat_id', $chat->id)
            ->where('id', '<', $current->first()->id)
            ->where('direction', WhatsAppMessage::DIRECTION_INBOUND)
            ->when($chat->is_group, fn ($q) => $q->where('sender_jid', $current->last()->sender_jid))
            ->whereNotNull('body')
            ->where('body', '!=', '')
            ->latest('id')
            ->value('body');

        return $previous === null ? null : ($chat->is_group ? $this->withoutBotMention((string) $previous) : (string) $previous);
    }

    private function withoutBotMention(string $text): string
    {
        return trim(preg_replace('/@\d{6,}/u', '', $text) ?? $text) ?: $text;
    }

    public function passesInboundGate(WhatsAppMessage $message, ?array $settings = null): bool
    {
        $settings ??= $this->settingsService->getAutoReplySettings();
        $chat = $message->chat;
        $skip = function (string $reason) use ($message) {
            Log::channel('whatsapp')->info('AutoReply: skipped — '.$reason, ['message_id' => $message->id]);

            return false;
        };

        if ($message->direction !== WhatsAppMessage::DIRECTION_INBOUND || ! $chat) {
            return false;
        }
        if (! ($settings['whatsapp_enabled'] ?? false) || ! ($settings['auto_reply'] ?? false)) {
            return $skip('auto-reply disabled');
        }

        $support = $this->resolveSupportInstance($settings);
        if ($support === '') {
            return $skip('no support instance configured');
        }
        if (! $this->inboundBelongsToSupportInstance($message, $support)) {
            return $skip('not received on the support instance');
        }
        if ($chat->isBotPaused()) {
            return $skip('bot paused for this chat ('.$chat->paused_reason.')');
        }

        $hasText = trim((string) $message->body) !== '';
        if (! $hasText && ! in_array($message->type, ['audio', 'image', 'video', 'document'], true)) {
            return $skip('nothing to answer');
        }

        if (! $chat->is_group) {
            if (! ($settings['auto_reply_private_enabled'] ?? true)) {
                return $skip('private replies disabled');
            }
            // "Staff during working hours, bot outside them."
            if (($settings['auto_reply_hours_enabled'] ?? false) && ($settings['auto_reply_hours_mode'] ?? 'always') === 'outside_only'
                && BusinessHours::fromSettings($settings)->isOpen()) {
                return $skip('working hours: staff answer private chats');
            }

            return true;
        }

        if (! ($settings['auto_reply_groups_enabled'] ?? false)) {
            return $skip('group replies disabled');
        }
        $allowed = $settings['auto_reply_allowed_groups'] ?? [];
        if ($allowed !== [] && ! in_array($chat->chat_jid, $allowed, true)) {
            return $skip('group not in allow-list');
        }

        // Text, an image caption or a voice note — answered only when addressed to the bot (mention / reply).
        return $this->addressesBot($message, $support) ? true : $skip('group message not addressed to the bot');
    }

    /** In a group: the bot is @mentioned, or the message replies to one of the bot's messages. */
    public function addressesBot(WhatsAppMessage $message, string $instanceName): bool
    {
        $payload = $message->payload ?? [];

        foreach ((array) ($payload['mentioned_jids'] ?? []) as $jid) {
            if ($this->bot->isBot($instanceName, $jid)) {
                return true;
            }
        }

        if ($message->quoted_message_id) {
            if ($this->bot->isBot($instanceName, $payload['quoted_participant'] ?? null)) {
                return true;
            }

            return WhatsAppMessage::query()
                ->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND)
                ->where('meta_message_id', $message->quoted_message_id)
                ->where('source', WhatsAppMessage::SOURCE_BOT)
                ->exists();
        }

        return false;
    }

    public function resolveSupportInstance(array $settings): string
    {
        $configured = trim((string) ($settings['auto_reply_evolution_instance'] ?? ''));

        return $configured !== '' ? $configured : trim((string) ($settings['evolution_instance_name'] ?? $this->settingsService->getSettings()['evolution_instance_name'] ?? ''));
    }

    public function instancesMatch(string $a, string $b): bool
    {
        $a = $this->normalizeInstanceName($a);
        $b = $this->normalizeInstanceName($b);

        return $a !== '' && $a === $b;
    }

    public function inboundBelongsToSupportInstance(WhatsAppMessage $message, string $supportInstance): bool
    {
        $payload = $message->payload ?? [];
        $inbound = (string) ($payload['evolution_instance_name'] ?? $payload['instance'] ?? '');
        if ($inbound === '' || $this->instancesMatch($inbound, $supportInstance)) {
            return true;
        }

        $uuid = (string) ($payload['evolution_instance_uuid'] ?? data_get($payload, 'provider_payload.instanceId') ?? '');
        if ($uuid !== '') {
            $name = EvolutionInstance::query()->where('evolution_uuid', $uuid)->value('instance_name');

            return is_string($name) && $this->instancesMatch($name, $supportInstance);
        }

        return false;
    }

    private function normalizeInstanceName(string $name): string
    {
        $name = urldecode(trim($name));

        return mb_strtolower(preg_replace('/\s+/u', ' ', $name) ?? $name);
    }
}
