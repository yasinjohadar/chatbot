<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled Commands for Backup System
Schedule::command('backup:run-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('backup:cleanup-expired')
    ->daily()
    ->at('02:00')
    ->withoutOverlapping();

Schedule::command('bot-knowledge:sync-due')
    ->hourly()
    ->withoutOverlapping();

// Index knowledge that has no embedding yet (added before the AI key, or during an outage).
Schedule::job(new \App\Jobs\EmbedKnowledgeChunksJob)
    ->hourlyAt(20);

// One follow-up to new WhatsApp leads that went quiet (only when enabled in the settings).
Schedule::command('whatsapp:send-lead-followups')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Bot stats log: keep 180 days (App\Models\WhatsAppBotRun::prunable).
Schedule::command('model:prune', ['--model' => [\App\Models\WhatsAppBotRun::class]])
    ->daily()
    ->at('03:00');
