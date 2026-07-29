<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BotKnowledgePage extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'bot_knowledge_source_id',
        'url',
        'title',
        'content',
        'content_hash',
        'status',
        'error',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(BotKnowledgeSource::class, 'bot_knowledge_source_id');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(BotKnowledgeChunk::class);
    }
}
