<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotMarketingFact extends Model
{
    protected $fillable = [
        'title',
        'exact_text',
        'priority',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'priority' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Currently in-effect facts: active and within their optional date window.
     */
    public function scopeCurrentlyValid($query)
    {
        $now = now();

        return $query->active()
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function scopeOrdered($query)
    {
        return $query->orderByDesc('priority')->orderBy('title');
    }
}
