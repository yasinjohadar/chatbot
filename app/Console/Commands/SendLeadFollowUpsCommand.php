<?php

namespace App\Console\Commands;

use App\Models\WhatsAppLead;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoResponder\AutoResponderSender;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One gentle follow-up to new leads who went quiet. Never more than one per lead, only between
 * 10:00 and 20:00 local time, and never when staff already answered or the chat is paused.
 */
class SendLeadFollowUpsCommand extends Command
{
    protected $signature = 'whatsapp:send-lead-followups';

    protected $description = 'Send one follow-up message to new WhatsApp leads that went quiet';

    /** Leads silent for longer than days + this window are left alone (no mass messages to old leads). */
    private const MAX_EXTRA_DAYS = 7;

    public function handle(WhatsAppSettingsService $settingsService, WhatsAppAutoReplyService $autoReply, AutoResponderSender $sender): int
    {
        $settings = $settingsService->getAutoReplySettings();
        if (! ($settings['whatsapp_enabled'] ?? false) || ! ($settings['auto_reply_followup_enabled'] ?? false)) {
            return self::SUCCESS;
        }

        $hour = (int) now()->timezone($settings['auto_reply_hours_timezone'] ?? 'Asia/Damascus')->format('G');
        if ($hour < 10 || $hour >= 20) {
            return self::SUCCESS;
        }

        $instance = $autoReply->resolveSupportInstance($settings);
        if ($instance === '') {
            return self::SUCCESS;
        }

        $days = (int) $settings['auto_reply_followup_days'];
        $sent = 0;

        WhatsAppLead::query()
            ->where('status', WhatsAppLead::STATUS_NEW)
            ->whereNull('follow_up_sent_at')
            ->with('chat')
            ->lazyById(100)
            ->each(function (WhatsAppLead $lead) use ($days, $settings, $instance, $sender, &$sent) {
                $chat = $lead->chat;
                if (! $chat || $chat->is_group || $chat->isBotPaused() || $chat->handoff_requested_at !== null) {
                    return;
                }

                $lastInbound = $chat->messages()->where('direction', WhatsAppMessage::DIRECTION_INBOUND)->latest('id')->first();
                if (! $lastInbound || $lastInbound->created_at->gt(now()->subDays($days))
                    || $lastInbound->created_at->lt(now()->subDays($days + self::MAX_EXTRA_DAYS))) {
                    return;
                }

                // A person already took over after the customer's last message.
                $staffAnswered = $chat->messages()
                    ->where('id', '>', $lastInbound->id)
                    ->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND)
                    ->whereIn('source', [WhatsAppMessage::SOURCE_PHONE, WhatsAppMessage::SOURCE_STAFF])
                    ->exists();
                if ($staffAnswered) {
                    return;
                }

                $text = strtr((string) $settings['auto_reply_followup_message'], [
                    '{name}' => $lead->name ?: '',
                    '{interest}' => $lead->interest ?: 'خدماتنا',
                ]);
                $text = trim(preg_replace('/ {2,}/u', ' ', $text) ?? $text);

                try {
                    $sender->sendText($instance, $chat, $text);
                    $lead->update(['follow_up_sent_at' => now()]);
                    $sent++;
                } catch (Throwable $e) {
                    Log::channel('whatsapp')->warning('Lead follow-up failed', ['lead_id' => $lead->id, 'error' => $e->getMessage()]);
                }
            });

        $this->info("Follow-ups sent: {$sent}");

        return self::SUCCESS;
    }
}
