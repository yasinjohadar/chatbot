<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\EvolutionInstance;
use App\Services\WhatsApp\Evolution\EvolutionService;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The support number the bot answers from: its phone JID and (when WhatsApp uses them in groups) its LID.
 * Used to tell whether a group message mentions the bot or replies to one of its messages.
 */
class BotIdentity
{
    public function __construct(private EvolutionService $evolution) {}

    /** @return string[] lowercase JIDs that identify the bot (phone JID, LID). */
    public function jids(string $instanceName): array
    {
        return Cache::remember('wa_bot_jids:'.$instanceName, now()->addHour(), function () use ($instanceName) {
            $instance = EvolutionInstance::where('instance_name', $instanceName)->first();
            $jids = [
                $instance?->owner_jid,
                $instance?->metadata['lid'] ?? null,
            ];

            if (! $instance?->owner_jid) {
                try {
                    $remote = $this->evolution->clientFor(null, $instanceName)->fetchInstances($instanceName);
                    $row = $remote[0]['instance'] ?? $remote[0] ?? [];
                    $jids[] = $row['ownerJid'] ?? $row['owner'] ?? null;
                } catch (Throwable) {
                    // Not reachable now: mention detection falls back to the learned LID / reply-to-bot.
                }
            }

            return array_values(array_unique(array_filter(array_map(
                fn ($jid) => is_string($jid) && $jid !== '' ? mb_strtolower($jid) : null,
                $jids,
            ))));
        });
    }

    public function isBot(string $instanceName, ?string $jid): bool
    {
        if ($jid === null || $jid === '') {
            return false;
        }

        $jid = mb_strtolower($jid);
        $user = self::user($jid);

        foreach ($this->jids($instanceName) as $botJid) {
            if ($jid === $botJid || ($user !== '' && $user === self::user($botJid))) {
                return true;
            }
        }

        return false;
    }

    /** Remember the bot's LID (seen as the participant of its own group messages). */
    public function learnLid(string $instanceName, ?string $jid): void
    {
        if (! is_string($jid) || ! str_ends_with($jid, '@lid')) {
            return;
        }

        $instance = EvolutionInstance::where('instance_name', $instanceName)->first();
        if ($instance && ($instance->metadata['lid'] ?? null) !== $jid) {
            $instance->update(['metadata' => array_merge($instance->metadata ?? [], ['lid' => $jid])]);
            Cache::forget('wa_bot_jids:'.$instanceName);
        }
    }

    /** "9639xxxx:12@s.whatsapp.net" → "9639xxxx" (device suffix and server stripped). */
    private static function user(string $jid): string
    {
        return explode(':', explode('@', $jid)[0])[0];
    }
}
