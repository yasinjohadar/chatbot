<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotTopic extends Model
{
    protected $fillable = [
        'bot_domain_id',
        'name',
        'keywords',
        'reply_guidelines',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'keywords' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(BotDomain::class, 'bot_domain_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function keywordsList(): array
    {
        return array_values(array_filter(array_map('trim', $this->keywords ?? [])));
    }
}
