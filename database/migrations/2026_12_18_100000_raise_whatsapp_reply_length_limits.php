<?php

use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * The old defaults (3 messages × 350 chars) silently cut technical answers. Installs still on
 * those exact defaults move to the new ones (6 × 1500); values an admin changed are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->replace('auto_reply_max_chunks', '3', '6');
        $this->replace('auto_reply_chunk_max_chars', '350', '1500');
    }

    public function down(): void
    {
        $this->replace('auto_reply_max_chunks', '6', '3');
        $this->replace('auto_reply_chunk_max_chars', '1500', '350');
    }

    private function replace(string $key, string $from, string $to): void
    {
        SystemSetting::query()->where('group', 'whatsapp')->where('key', $key)->where('value', $from)->update(['value' => $to]);
    }
};
