<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone who showed real interest in a private chat (saved by the bot's save_lead tool). */
class WhatsAppLead extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_ENROLLED = 'enrolled';

    public const STATUS_NOT_INTERESTED = 'not_interested';

    public const STATUSES = [self::STATUS_NEW, self::STATUS_CONTACTED, self::STATUS_ENROLLED, self::STATUS_NOT_INTERESTED];

    protected $table = 'whatsapp_leads';

    protected $fillable = ['chat_id', 'contact_id', 'name', 'phone', 'interest', 'summary', 'status', 'notes', 'follow_up_sent_at'];

    protected $casts = ['follow_up_sent_at' => 'datetime'];

    public function chat(): BelongsTo
    {
        return $this->belongsTo(WhatsAppChat::class, 'chat_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(WhatsAppContact::class, 'contact_id');
    }

    public static function phoneFromJid(string $jid): ?string
    {
        $digits = preg_replace('/\D/', '', explode('@', $jid)[0]) ?? '';

        return $digits !== '' && ! str_ends_with($jid, '@lid') ? $digits : null;
    }
}
