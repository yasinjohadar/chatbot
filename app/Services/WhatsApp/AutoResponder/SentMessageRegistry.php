<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Cache;

/**
 * Remembers the WhatsApp ids of messages sent through the Evolution API (bot replies, dashboard sends,
 * broadcasts). A `fromMe` webhook whose id is NOT here was typed on the phone by a staff member.
 */
class SentMessageRegistry
{
    private const PREFIX = 'wa_api_sent:';

    private const TTL_HOURS = 6;

    public function remember(?string $messageId): void
    {
        if ($messageId !== null && $messageId !== '') {
            Cache::put(self::PREFIX.$messageId, true, now()->addHours(self::TTL_HOURS));
        }
    }

    /** Extract and remember the message id from an Evolution send response (any shape). */
    public function rememberFromResult(mixed $result): void
    {
        $this->remember(self::extractId($result));
    }

    public function wasSentByApi(string $messageId): bool
    {
        if (Cache::has(self::PREFIX.$messageId)) {
            return true;
        }

        return WhatsAppMessage::query()
            ->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND)
            ->where('meta_message_id', $messageId)
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', WhatsAppMessage::SOURCE_PHONE))
            ->exists();
    }

    public static function extractId(mixed $result): ?string
    {
        if (is_object($result)) {
            $result = method_exists($result, 'toArray') ? $result->toArray() : (array) $result;
        }

        if (! is_array($result)) {
            return null;
        }

        foreach (['key.id', 'message_id', 'messageId', 'messages.0.id', 'id', 'result.key.id', 'data.key.id', 'rawResponse.key.id', 'rawResponse.messageId'] as $path) {
            $value = data_get($result, $path);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
