<?php

namespace App\Jobs;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\AutoResponder\SentMessageRegistry;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Runs a few seconds after a `fromMe` webhook. If the message was not sent through our API (bot reply,
 * dashboard, broadcast), a staff member typed it on the phone: the bot goes quiet in that chat.
 * The delay covers the race where the webhook arrives before our own send has recorded its id.
 */
class DetectStaffInterventionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const GRACE_SECONDS = 15;

    /** @param  int  $messageId  the tentative outbound "phone" row created from the webhook */
    public function __construct(public int $messageId)
    {
        $this->onQueue('whatsapp');
    }

    public function handle(SentMessageRegistry $registry, WhatsAppSettingsService $settings): void
    {
        $message = WhatsAppMessage::with('chat')->find($this->messageId);
        if (! $message || $message->source !== WhatsAppMessage::SOURCE_PHONE) {
            return;
        }

        if ($message->meta_message_id && $registry->wasSentByApi($message->meta_message_id)) {
            // Our own send echoed back by the webhook: the real record already exists.
            $message->delete();

            return;
        }

        $chat = $message->chat;
        if (! $chat || $chat->is_group) {
            return;
        }

        $minutes = (int) ($settings->getSettings()['auto_reply_staff_pause_minutes'] ?? 60);

        // Staff answered: a pending handoff is resolved, the normal staff pause starts now.
        $chat->update([
            'bot_paused_until' => now()->addMinutes($minutes),
            'paused_reason' => WhatsAppChat::PAUSE_STAFF,
            'handoff_requested_at' => null,
            'handoff_reason' => null,
        ]);

        Log::channel('whatsapp')->info('AutoResponder: staff replied from the phone — bot paused', [
            'chat_id' => $chat->id,
            'minutes' => $minutes,
        ]);
    }
}
