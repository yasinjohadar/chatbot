<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BotKnowledgeSource extends Model
{
    public const TYPE_UPLOAD = 'upload';

    public const TYPE_URL = 'url';

    public const TYPE_SITE = 'site';

    public const STATUS_IDLE = 'idle';

    public const STATUS_PENDING = 'pending';

    public const STATUS_SYNCING = 'syncing';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    /** Shown as last_error on a ready source whose text is saved but not indexed for semantic search yet. */
    public const NOTE_NOT_EMBEDDED = 'حُفظ المحتوى، لكن الفهرسة الذكية لم تكتمل (تحقق من مفتاح مزود الـ Embeddings). تُعاد المحاولة تلقائياً كل ساعة.';

    /** Which WhatsApp assistant may use this source. */
    public const AUDIENCE_CUSTOMER = 'customer';

    public const AUDIENCE_TECHNICAL = 'technical';

    public const AUDIENCE_BOTH = 'both';

    public const AUDIENCES = [self::AUDIENCE_CUSTOMER, self::AUDIENCE_TECHNICAL, self::AUDIENCE_BOTH];

    protected $fillable = [
        'name',
        'type',
        'source_uri',
        'bot_domain_id',
        'audience',
        'is_active',
        'max_pages',
        'refresh_hours',
        'sync_status',
        'last_synced_at',
        'next_sync_at',
        'pages_count',
        'chunks_count',
        'last_error',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'max_pages' => 'integer',
            'refresh_hours' => 'integer',
            'pages_count' => 'integer',
            'chunks_count' => 'integer',
            'last_synced_at' => 'datetime',
            'next_sync_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(BotDomain::class, 'bot_domain_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(BotKnowledgePage::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(BotKnowledgeChunk::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDueForSync($query)
    {
        return $query->active()
            ->where(function ($q) {
                $q->whereNull('next_sync_at')->orWhere('next_sync_at', '<=', now());
            })
            ->whereIn('type', [self::TYPE_URL, self::TYPE_SITE]);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_UPLOAD => 'رفع ملف',
            self::TYPE_URL => 'رابط صفحة',
            self::TYPE_SITE => 'موقع توثيق',
            default => $this->type,
        };
    }
}
