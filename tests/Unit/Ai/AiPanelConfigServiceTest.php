<?php

use App\Models\SystemSetting;
use App\Providers\AppServiceProvider;
use App\Services\Ai\AiPanelConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(fn () => Queue::fake());

/** A panel file as older versions wrote it. */
function legacyPanelFile(array $panel): string
{
    $path = tempnam(sys_get_temp_dir(), 'panel');
    file_put_contents($path, '<?php return '.var_export($panel, true).';');

    return $path;
}

it('keeps keys in the database, encrypted, and uses them after a restart', function () {
    app(AiPanelConfigService::class)->savePanel([
        'default' => 'openai',
        'registry' => [],
        'providers' => ['openai' => ['key' => 'test-secret-key']],
    ]);

    $stored = SystemSetting::firstWhere('group', 'ai_panel')->value;
    expect($stored)->toContain(AiPanelConfigService::ENCRYPTED_PREFIX)->not->toContain('test-secret-key')
        ->and(config('ai.providers.openai.key'))->toBe('test-secret-key');

    // A new container: nothing but the database is left.
    config(['ai' => require config_path('ai.php')]);
    expect(config('ai.providers.openai.key'))->not->toBe('test-secret-key');
    (new AppServiceProvider(app()))->boot();
    expect(config('ai.providers.openai.key'))->toBe('test-secret-key');
});

it('moves the old panel file into the database once', function () {
    $service = app(AiPanelConfigService::class);
    $file = legacyPanelFile([
        'registry' => [['id' => 'm', 'provider' => 'openai', 'model_key' => 'gpt', 'name' => 'نموذج']],
        'providers' => [
            'openai' => ['key' => AiPanelConfigService::ENCRYPTED_PREFIX.Crypt::encryptString('old-key')],
            'groq' => ['key' => 'plain-key'],
        ],
    ]);

    expect($service->importLegacyFile(['no-such-file', $file]))->toBeTrue()
        ->and($service->mergedConfig()['providers']['openai']['key'])->toBe('old-key')
        ->and($service->mergedConfig()['providers']['groq']['key'])->toBe('plain-key')
        ->and($service->findRegistryModel('m')['name'])->toBe('نموذج')
        ->and(SystemSetting::firstWhere('group', 'ai_panel')->value)->not->toContain('plain-key');

    // What the admin saved later is never overwritten.
    expect($service->importLegacyFile([legacyPanelFile(['providers' => ['openai' => ['key' => 'other']]])]))->toBeFalse()
        ->and($service->mergedConfig()['providers']['openai']['key'])->toBe('old-key');
});
