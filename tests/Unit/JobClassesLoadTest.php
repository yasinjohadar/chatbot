<?php

/*
 * A fatal at class-load time (e.g. redeclaring Queueable's untyped $queue as `public string $queue`)
 * cannot be caught at runtime and silently kills every dispatch. Load every job to catch it here.
 */
it('loads every queued job class', function () {
    $root = dirname(__DIR__, 2).'/app/Jobs';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    $count = 0;

    foreach ($files as $file) {
        $relative = substr($file->getPathname(), strlen($root) + 1, -4);
        $class = 'App\\Jobs\\'.str_replace(['/', '\\'], '\\', $relative);
        expect(class_exists($class))->toBeTrue("{$class} failed to load");
        $count++;
    }

    expect($count)->toBeGreaterThan(0);
});

it('puts the WhatsApp jobs on the whatsapp queue', function () {
    $event = new App\Models\WhatsAppWebhookEvent(['event_id' => 'x', 'payload' => []]);

    expect((new App\Jobs\ProcessWhatsAppWebhookEventJob($event))->queue)->toBe('whatsapp')
        ->and((new App\Jobs\ProcessWhatsAppAutoReplyJob('1'))->queue)->toBe('whatsapp')
        ->and((new App\Jobs\DetectStaffInterventionJob(1))->queue)->toBe('whatsapp');
});
