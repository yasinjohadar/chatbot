<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An answer written or approved by the team. Similar questions get its content with top
 * priority in the assistant's instructions (the model still words the reply).
 */
class BotApprovedAnswer extends Model
{
    protected $table = 'bot_approved_answers';

    protected $fillable = [
        'question', 'answer', 'audience', 'is_active', 'embedding', 'embedding_model',
        'source_run_id', 'created_by', 'usage_count', 'last_used_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'embedding' => 'array',
        'last_used_at' => 'datetime',
    ];

    protected $hidden = ['embedding'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Answers usable for this audience (customer | technical), including "both". */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->whereIn('audience', [$audience, BotKnowledgeSource::AUDIENCE_BOTH]);
    }

    public function sourceRun(): BelongsTo
    {
        return $this->belongsTo(WhatsAppBotRun::class, 'source_run_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isIndexed(): bool
    {
        return is_array($this->embedding) && $this->embedding !== [];
    }
}
