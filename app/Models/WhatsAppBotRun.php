<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One reply the bot generated with the AI model: outcome, knowledge found, tokens, cost and time.
 * Kept for 180 days (pruned daily).
 */
class WhatsAppBotRun extends Model
{
    use Prunable;

    public const OUTCOME_ANSWERED = 'answered';

    public const OUTCOME_FAILED = 'failed';

    public const OUTCOME_HANDOFF = 'handoff';

    public const RATING_UP = 'up';

    public const RATING_DOWN = 'down';

    public const REVIEW_CORRECTED = 'corrected';

    public const REVIEW_OK = 'ok';

    public const REVIEW_DISMISSED = 'dismissed';

    public const RETENTION_DAYS = 180;

    public const UPDATED_AT = null;

    protected $table = 'whatsapp_bot_runs';

    protected $guarded = ['id'];

    protected $casts = [
        'is_group' => 'boolean',
        'web_used' => 'boolean',
        'tools' => 'array',
        'cost_usd' => 'float',
        'approved_answer_ids' => 'array',
        'student_rated_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function chat(): BelongsTo
    {
        return $this->belongsTo(WhatsAppChat::class, 'chat_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(WhatsAppMessage::class, 'message_id');
    }

    /** The messages/files the bot sent for this run. */
    public function replies(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'bot_run_id')->orderBy('id');
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /** Runs that did not end in a good answer: failed, handed off, or answered without any knowledge. */
    public function scopeNotWellAnswered(Builder $query, ?string $reason = null): Builder
    {
        return match ($reason) {
            self::OUTCOME_FAILED, self::OUTCOME_HANDOFF => $query->where('outcome', $reason),
            'no_knowledge' => $query->where('outcome', self::OUTCOME_ANSWERED)->where('knowledge_hits', 0),
            'rated_down' => $query->where('student_rating', self::RATING_DOWN),
            default => $query->where(fn (Builder $q) => $q->whereIn('outcome', [self::OUTCOME_FAILED, self::OUTCOME_HANDOFF])
                ->orWhere(fn (Builder $q) => $q->where('outcome', self::OUTCOME_ANSWERED)->where('knowledge_hits', 0))
                ->orWhere('student_rating', self::RATING_DOWN)),
        };
    }

    /** Main reason shown for a run that needs attention (a student's thumbs-down wins). */
    public function attentionReason(): ?string
    {
        return match (true) {
            $this->student_rating === self::RATING_DOWN => 'rated_down',
            $this->outcome === self::OUTCOME_FAILED, $this->outcome === self::OUTCOME_HANDOFF => $this->outcome,
            $this->knowledge_hits === 0 => 'no_knowledge',
            default => null,
        };
    }
}
