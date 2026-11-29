<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotKnowledgeChunk extends Model
{
    protected $fillable = [
        'bot_knowledge_source_id',
        'bot_knowledge_page_id',
        'chunk_index',
        'content',
        'embedding',
        'embedding_model',
        'token_estimate',
    ];

    protected function casts(): array
    {
        return [
            'embedding' => 'array',
            'chunk_index' => 'integer',
            'token_estimate' => 'integer',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BotKnowledgeSource::class, 'bot_knowledge_source_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(BotKnowledgePage::class, 'bot_knowledge_page_id');
    }

    public function scopeWithEmbedding($query)
    {
        return $query->whereNotNull('embedding');
    }
}
