<?php

use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Follow-up questions now wait for the end of the cooldown instead of being dropped, so the old
 * 45s default would make customers wait. Installs still on it move to 10s; changed values are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->replace('45', '10');
    }

    public function down(): void
    {
        $this->replace('10', '45');
    }

    private function replace(string $from, string $to): void
    {
        SystemSetting::query()->where('group', 'whatsapp')->where('key', 'auto_reply_contact_cooldown')->where('value', $from)->update(['value' => $to]);
    }
};
