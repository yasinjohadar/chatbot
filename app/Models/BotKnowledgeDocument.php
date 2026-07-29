<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotKnowledgeDocument extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'title',
        'file_path',
        'mime',
        'status',
        'extracted_text',
        'error',
    ];

    public function scopeProcessed($query)
    {
        return $query->where('status', self::STATUS_PROCESSED);
    }

    public function isProcessed(): bool
    {
        return $this->status === self::STATUS_PROCESSED;
    }
}
