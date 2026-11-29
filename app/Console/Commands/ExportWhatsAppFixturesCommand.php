<?php

namespace App\Console\Commands;

use App\Models\WhatsAppWebhookEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Copies real Evolution webhook payloads into test fixtures (phone numbers masked), so the
 * parser can be checked against what a connected number actually sends (groups, mentions, LIDs…).
 */
class ExportWhatsAppFixturesCommand extends Command
{
    protected $signature = 'whatsapp:export-fixtures {--limit=20 : Number of latest message events} {--path=tests/Fixtures/evolution/captured}';

    protected $description = 'Export the latest Evolution messages.upsert webhook payloads as masked test fixtures';

    public function handle(): int
    {
        $events = WhatsAppWebhookEvent::query()->latest('id')->limit(500)->get()
            ->filter(fn ($e) => str_contains(strtolower((string) ($e->payload['event'] ?? '')), 'messages.upsert'))
            ->take((int) $this->option('limit'));

        if ($events->isEmpty()) {
            $this->warn('No messages.upsert events stored yet. Connect a number, send some messages (private, group mention, reply), then run again.');

            return self::SUCCESS;
        }

        $dir = base_path($this->option('path'));
        File::ensureDirectoryExists($dir);

        foreach ($events as $event) {
            $data = $event->payload['data'] ?? [];
            $kind = match (true) {
                (bool) data_get($data, 'key.fromMe') => 'from-me',
                str_ends_with((string) data_get($data, 'key.remoteJid'), '@g.us') => 'group',
                default => 'private',
            };
            $file = sprintf('%s/%d-%s.json', $dir, $event->id, $kind);
            File::put($file, json_encode($this->mask($event->payload), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->line('  '.basename($file));
        }

        $this->info("Exported {$events->count()} fixture(s) to {$this->option('path')}");

        return self::SUCCESS;
    }

    /** Keep the country code and last 2 digits of every phone-like number; drop media payloads. */
    private function mask(mixed $value): mixed
    {
        if (is_array($value)) {
            unset($value['base64'], $value['jpegThumbnail'], $value['apikey']);

            return array_map(fn ($v) => $this->mask($v), $value);
        }

        if (is_string($value)) {
            return preg_replace_callback('/\b(\d{3})(\d{5,})(\d{2})\b/', fn ($m) => $m[1].str_repeat('0', strlen($m[2])).$m[3], $value);
        }

        return $value;
    }
}
