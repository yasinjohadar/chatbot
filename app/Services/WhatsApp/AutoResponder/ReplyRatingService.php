<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\DTOs\WhatsApp\InboundMessageDTO;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Log;

/**
 * Turns a student's WhatsApp reaction on a bot reply into a rating of that reply's run.
 * Groups: only the member who asked can rate. Unknown emojis are ignored.
 */
class ReplyRatingService
{
    private const POSITIVE = ['👍', '❤️', '❤', '🙏', '👌', '💯'];

    private const NEGATIVE = ['👎'];

    public function fromReaction(InboundMessageDTO $reaction): void
    {
        if ($reaction->reactionTargetId === null) {
            return;
        }

        $target = WhatsAppMessage::query()
            ->where('meta_message_id', $reaction->reactionTargetId)
            ->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND)
            ->whereNotNull('bot_run_id')
            ->first();
        $run = $target ? WhatsAppBotRun::with('message')->find($target->bot_run_id) : null;
        if (! $run) {
            return;
        }

        // In groups only the asker's opinion counts.
        if ($run->is_group && $run->message?->sender_jid !== $reaction->from) {
            return;
        }

        $emoji = trim((string) $reaction->textBody);
        $rating = $emoji === '' ? null : self::ratingFor($emoji);
        if ($emoji !== '' && $rating === null) {
            return; // a reaction that says nothing about the answer
        }

        $run->update(['student_rating' => $rating, 'student_rated_at' => $rating ? now() : null]);

        Log::channel('whatsapp')->info('AutoReply: student rating', ['run_id' => $run->id, 'rating' => $rating]);
    }

    /** up | down | null; skin-tone variants count as their base emoji. */
    public static function ratingFor(string $emoji): ?string
    {
        $base = preg_replace('/[\x{1F3FB}-\x{1F3FF}\x{FE0F}]/u', '', $emoji) ?? $emoji;

        return match (true) {
            in_array($base, self::NEGATIVE, true) => WhatsAppBotRun::RATING_DOWN,
            in_array($base, self::POSITIVE, true) || in_array($emoji, self::POSITIVE, true) => WhatsAppBotRun::RATING_UP,
            default => null,
        };
    }
}
