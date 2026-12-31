<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppLead;
use App\Models\WhatsAppMessage;
use App\Support\WhatsAppRecipientNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * One customer, one chat. WhatsApp may deliver a customer's messages under a hidden id (LID) with no phone,
 * while our own replies to them carry the phone. Every webhook that links the two is remembered here, and
 * the two chats become one: staff replies pause the bot, and the panel shows the phone.
 */
class ContactIdentity
{
    private const EVIDENCE_PREFIX = 'wa_lid_evidence:';

    public function __construct(private BotIdentity $bot) {}

    /** The phone JID of a hidden id when it is known, else the JID as given. */
    public function resolve(string $jid): string
    {
        if (! self::isLid($jid)) {
            return $jid;
        }

        return (string) (DB::table('whatsapp_lids')->where('lid', $jid)->value('phone_jid') ?? $jid);
    }

    /** Learn from any Evolution webhook: message keys that carry both ids, and delivery / read receipts. */
    public function learnFromPayload(array $payload): void
    {
        $instance = (string) ($payload['instance'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $records = is_array($data['messages'] ?? null) ? $data['messages'] : (array_is_list($data) ? $data : [$data]);

        foreach ($records as $record) {
            if (! is_array($record)) {
                continue;
            }
            $key = is_array($record['key'] ?? null) ? $record['key'] : [];

            // In our own messages the second id can be ours, not the customer's.
            if ($key !== [] && ! ($key['fromMe'] ?? false)) {
                $this->learn($instance, $key['remoteJid'] ?? null, $key['remoteJidAlt'] ?? null);
                $this->learn($instance, $key['participant'] ?? null, $key['participantAlt'] ?? null);
            }

            if (is_string($record['keyId'] ?? null) && is_string($record['remoteJid'] ?? null)) {
                $this->learnFromReceipt($instance, $record['keyId'], $record['remoteJid']);
            }
        }
    }

    /** A receipt may arrive before its message is stored: use it once the message exists. */
    public function learnFromEarlierReceipt(string $instance, string $messageId): void
    {
        $jid = Cache::pull(self::EVIDENCE_PREFIX.$messageId);
        if (is_string($jid)) {
            $this->learnFromReceipt($instance, $messageId, $jid);
        }
    }

    /** A receipt names the chat of one message we sent; the other name of that chat is where we stored it. */
    private function learnFromReceipt(string $instance, string $messageId, string $jid): void
    {
        $message = WhatsAppMessage::query()->with('chat')->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND)
            ->where('meta_message_id', $messageId)->first();
        if (! $message) {
            Cache::put(self::EVIDENCE_PREFIX.$messageId, $jid, now()->addHour());

            return;
        }

        if ($message->chat && ! $message->chat->is_group) {
            $this->learn($instance, $message->chat->chat_jid, $jid);
        }
    }

    /** Remember that a hidden id and a phone are the same person (in either order; anything else is ignored). */
    private function learn(string $instance, mixed $a, mixed $b): void
    {
        if (! is_string($a) || ! is_string($b)) {
            return;
        }

        [$a, $b] = [self::clean($a), self::clean($b)];
        [$lid, $phone] = self::isLid($a) ? [$a, $b] : [$b, $a];
        if (! self::isLid($lid) || ! WhatsAppRecipientNormalizer::isValidIndividualJid($phone) || $this->resolve($lid) === $phone) {
            return;
        }
        if ($this->bot->isBot($instance, $lid) || $this->bot->isBot($instance, $phone)) {
            return;
        }

        DB::transaction(function () use ($lid, $phone) {
            DB::table('whatsapp_lids')->updateOrInsert(['lid' => $lid], ['phone_jid' => $phone, 'created_at' => now(), 'updated_at' => now()]);
            foreach (WhatsAppChat::where('chat_jid', $lid)->lockForUpdate()->get() as $chat) {
                $this->mergeInto($chat, $phone);
            }
        });

        Log::channel('whatsapp')->info('Hidden WhatsApp id linked to its phone', ['lid' => $lid]);
    }

    private function mergeInto(WhatsAppChat $hidden, string $phone): void
    {
        $lid = $hidden->chat_jid;
        $contact = WhatsAppContact::findOrCreateByWaId($phone, $hidden->title);
        if (! $contact->name && $hidden->title) {
            $contact->update(['name' => $hidden->title]);
        }

        $chat = WhatsAppChat::where('instance_name', $hidden->instance_name)->where('chat_jid', $phone)->lockForUpdate()->first();
        $target = $chat ?? $hidden;
        WhatsAppMessage::where('chat_id', $hidden->id)->update(['chat_id' => $target->id, 'contact_id' => $contact->id]);
        WhatsAppMessage::where('chat_id', $target->id)->where('sender_jid', $lid)->update(['sender_jid' => $phone]);
        $this->moveLead($hidden, $target, $contact, $phone);

        if (! $chat) {
            $hidden->update(['chat_jid' => $phone]);

            return;
        }

        WhatsAppBotRun::where('chat_id', $hidden->id)->update(['chat_id' => $chat->id]);

        // Keep the longer pause (or wait for staff), whichever chat has it.
        $pause = $hidden->bot_paused_until?->isFuture() && (! $chat->bot_paused_until?->isFuture() || $hidden->bot_paused_until->gt($chat->bot_paused_until))
            ? $hidden->only(['bot_paused_until', 'paused_reason', 'handoff_requested_at', 'handoff_reason'])
            : [];
        $chat->update([
            ...$pause,
            'title' => $hidden->title ?: $chat->title,
            'last_message_at' => max($hidden->last_message_at, $chat->last_message_at),
        ]);
        $hidden->delete();
    }

    private function moveLead(WhatsAppChat $from, WhatsAppChat $to, WhatsAppContact $contact, string $phone): void
    {
        $lead = WhatsAppLead::where('chat_id', $from->id)->first();
        if (! $lead) {
            return;
        }

        $existing = $from->is($to) ? null : WhatsAppLead::where('chat_id', $to->id)->first();
        if (! $existing) {
            $lead->update(['chat_id' => $to->id, 'contact_id' => $contact->id, 'phone' => $lead->phone ?: WhatsAppLead::phoneFromJid($phone)]);

            return;
        }

        foreach (['name', 'phone', 'interest', 'summary', 'notes'] as $field) {
            $existing->{$field} = $existing->{$field} ?: $lead->{$field};
        }
        $existing->save();
        $lead->delete();
    }

    private static function isLid(string $jid): bool
    {
        return str_ends_with($jid, '@lid');
    }

    /** Without the device part: "9639xxxx:12@s.whatsapp.net" → "9639xxxx@s.whatsapp.net". */
    private static function clean(string $jid): string
    {
        return (string) preg_replace('/:\d+@/', '@', trim($jid));
    }
}
