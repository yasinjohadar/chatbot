<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A WhatsApp conversation (private chat or group) on the support instance, with bot state.
 */
class WhatsAppChat extends Model
{
    public const PAUSE_STAFF = 'staff';

    public const PAUSE_HANDOFF = 'handoff';

    public const PAUSE_MANUAL = 'manual';

    protected $table = 'whatsapp_chats';

    protected $fillable = [
        'instance_name',
        'chat_jid',
        'is_group',
        'title',
        'bot_paused_until',
        'paused_reason',
        'handoff_requested_at',
        'handoff_reason',
        'last_message_at',
    ];

    protected $casts = [
        'is_group' => 'boolean',
        'bot_paused_until' => 'datetime',
        'handoff_requested_at' => 'datetime',
        'last_message_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'chat_id');
    }

    public static function forJid(string $instanceName, string $chatJid, bool $isGroup, ?string $title = null): self
    {
        $chat = static::firstOrCreate(
            ['instance_name' => $instanceName, 'chat_jid' => $chatJid],
            ['is_group' => $isGroup, 'title' => $title],
        );

        if ($title && ! $chat->title) {
            $chat->update(['title' => $title]);
        }

        return $chat;
    }

    /**
     * The bot is silent: staff answered, or it was paused by hand. A customer waiting for staff is not left
     * in silence: the bot keeps answering until a staff member replies (see isAwaitingHuman).
     */
    public function isBotPaused(): bool
    {
        return $this->paused_reason !== self::PAUSE_HANDOFF && (bool) $this->bot_paused_until?->isFuture();
    }

    /** The customer asked for a person and nobody answered yet; bot_paused_until is how long they stay on the waiting list. */
    public function isAwaitingHuman(): bool
    {
        return $this->handoff_requested_at !== null && (bool) $this->bot_paused_until?->isFuture();
    }

    public function pause(string $reason, \DateTimeInterface $until): void
    {
        $this->update(['bot_paused_until' => $until, 'paused_reason' => $reason]);
    }

    public function requestHandoff(string $reason, \DateTimeInterface $until): void
    {
        $this->update([
            'handoff_requested_at' => now(),
            'handoff_reason' => $reason,
            'bot_paused_until' => $until,
            'paused_reason' => self::PAUSE_HANDOFF,
        ]);
    }

    public function resumeBot(): void
    {
        $this->update([
            'bot_paused_until' => null,
            'paused_reason' => null,
            'handoff_requested_at' => null,
            'handoff_reason' => null,
        ]);
    }

    /** Chats waiting for a human: handoff requested, nobody answered yet, waiting time not over. */
    public function scopeAwaitingHuman(Builder $query): Builder
    {
        return $query->whereNotNull('handoff_requested_at')->where('bot_paused_until', '>', now());
    }
}
