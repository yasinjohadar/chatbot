<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPresenceService;
use App\Services\WhatsApp\Evolution\EvolutionRotatingSendService;
use App\Services\WhatsApp\Evolution\EvolutionService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the bot's replies like a person would: read receipt → "typing…" → message,
 * always from the support instance, quoting + mentioning the asker in groups.
 */
class AutoResponderSender
{
    public function __construct(
        private EvolutionService $evolution,
        private EvolutionRotatingSendService $rotatingSend,
        private WhatsAppAutoReplyPresenceService $presence,
        private SentMessageRegistry $registry,
    ) {}

    /** Blue ticks for the messages being answered (best effort). */
    public function markRead(string $instanceName, WhatsAppChat $chat, iterable $messages): void
    {
        $items = [];
        foreach ($messages as $message) {
            /** @var WhatsAppMessage $message */
            if (! $message->meta_message_id) {
                continue;
            }
            $items[] = array_filter([
                'remoteJid' => $chat->chat_jid,
                'id' => $message->meta_message_id,
                'participant' => $chat->is_group ? $message->sender_jid : null,
            ]);
        }

        if ($items === []) {
            return;
        }

        try {
            $this->evolution->clientFor(null, $instanceName)->markMessageAsRead($instanceName, $items);
        } catch (Throwable $e) {
            Log::channel('whatsapp')->info('AutoResponder: mark as read failed', ['error' => $e->getMessage()]);
        }
    }

    public function typing(string $instanceName, WhatsAppChat $chat, int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        $this->presence->sendComposing($instanceName, $chat->chat_jid, $milliseconds);
        usleep($milliseconds * 1000);
    }

    /**
     * @param  WhatsAppMessage|null  $replyTo  In groups: the question to quote and whose author to mention.
     */
    public function sendText(string $instanceName, WhatsAppChat $chat, string $text, ?WhatsAppMessage $replyTo = null, string $source = WhatsAppMessage::SOURCE_BOT): WhatsAppMessage
    {
        $options = [];
        if ($chat->is_group && $replyTo) {
            if ($replyTo->meta_message_id) {
                $options['quoted'] = [
                    'key' => array_filter([
                        'remoteJid' => $chat->chat_jid,
                        'fromMe' => false,
                        'id' => $replyTo->meta_message_id,
                        'participant' => $replyTo->sender_jid,
                    ], fn ($v) => $v !== null),
                    'message' => ['conversation' => (string) $replyTo->body],
                ];
            }
            if ($replyTo->sender_jid) {
                $options['mentioned'] = [$replyTo->sender_jid];
            }
        }

        $contact = $replyTo?->contact ?? WhatsAppContact::findOrCreateByWaId($chat->chat_jid);
        $message = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'contact_id' => $contact->id,
            'chat_id' => $chat->id,
            'is_group' => $chat->is_group,
            'source' => $source,
            'quoted_message_id' => $replyTo?->meta_message_id,
            'type' => WhatsAppMessage::TYPE_TEXT,
            'body' => $text,
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'payload' => ['evolution_instance_name' => $instanceName],
        ]);

        try {
            $sent = $this->rotatingSend->sendWithRotation(
                fn (string $instance) => $this->evolution->clientFor(null, $instance)->sendText($instance, $chat->chat_jid, $text, $options),
                $instanceName,
            );
        } catch (Throwable $e) {
            $message->update(['status' => WhatsAppMessage::STATUS_FAILED, 'error' => ['message' => $e->getMessage()]]);
            throw $e;
        }

        $id = SentMessageRegistry::extractId($sent['result']);
        $this->registry->remember($id);
        $message->update(['meta_message_id' => $id, 'status' => WhatsAppMessage::STATUS_SENT]);
        $chat->update(['last_message_at' => now()]);

        return $message;
    }
}
