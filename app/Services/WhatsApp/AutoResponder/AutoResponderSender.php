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
    public function sendText(string $instanceName, WhatsAppChat $chat, string $text, ?WhatsAppMessage $replyTo = null, string $source = WhatsAppMessage::SOURCE_BOT, ?int $botRunId = null): WhatsAppMessage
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

        $message = $this->createOutbound($instanceName, $chat, WhatsAppMessage::TYPE_TEXT, $text, $replyTo, $source, botRunId: $botRunId);

        return $this->deliver($message, $chat, $instanceName,
            fn (string $instance) => $this->evolution->clientFor(null, $instance)->sendText($instance, $chat->chat_jid, $text, $options));
    }

    /**
     * Send a text file (long code, overflow of a long answer). It is never quoted: the text
     * part before it already quotes the question in groups.
     */
    public function sendDocument(string $instanceName, WhatsAppChat $chat, string $fileName, string $content, ?WhatsAppMessage $replyTo = null, ?int $botRunId = null): WhatsAppMessage
    {
        $message = $this->createOutbound($instanceName, $chat, WhatsAppMessage::TYPE_DOCUMENT, $fileName, $replyTo, WhatsAppMessage::SOURCE_BOT, [
            'file_name' => $fileName,
            // Kept for the inbox when reasonably small.
            'file_content' => strlen($content) <= 65536 ? $content : null,
        ], $botRunId);

        $payload = [
            'number' => $chat->chat_jid,
            'mediatype' => 'document',
            'mimetype' => str_ends_with($fileName, '.md') ? 'text/markdown' : 'text/plain',
            'media' => base64_encode($content),
            'fileName' => $fileName,
        ];

        return $this->deliver($message, $chat, $instanceName,
            fn (string $instance) => $this->evolution->clientFor(null, $instance)->sendMedia($instance, $payload));
    }

    private function createOutbound(string $instanceName, WhatsAppChat $chat, string $type, string $body, ?WhatsAppMessage $replyTo, string $source, array $extra = [], ?int $botRunId = null): WhatsAppMessage
    {
        $contact = $replyTo?->contact ?? WhatsAppContact::findOrCreateByWaId($chat->chat_jid);

        return WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'contact_id' => $contact->id,
            'chat_id' => $chat->id,
            'is_group' => $chat->is_group,
            'source' => $source,
            'bot_run_id' => $botRunId,
            'quoted_message_id' => $type === WhatsAppMessage::TYPE_TEXT ? $replyTo?->meta_message_id : null,
            'type' => $type,
            'body' => $body,
            'status' => WhatsAppMessage::STATUS_QUEUED,
            'payload' => ['evolution_instance_name' => $instanceName, ...array_filter($extra, fn ($v) => $v !== null)],
        ]);
    }

    /** Send through the rotating sender (so the id is registered and its fromMe echo is not taken for staff). */
    private function deliver(WhatsAppMessage $message, WhatsAppChat $chat, string $instanceName, callable $send): WhatsAppMessage
    {
        try {
            $sent = $this->rotatingSend->sendWithRotation($send, $instanceName);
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
