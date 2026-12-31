<?php

use App\Models\EmailSetting;
use App\Models\User;
use App\Services\Ai\AiPanelConfigService;
use App\Services\SiteSettingsService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();

    // The AI pages read/write storage/app/ai-panel.php: sandbox it.
    $path = storage_path('app/ai-panel.php');
    $this->panelBackup = File::exists($path) ? File::get($path) : null;
    File::put($path, "<?php\n\nreturn ['registry' => [], 'providers' => []];\n");

    $this->admin = User::factory()->create();
});

afterEach(function () {
    $path = storage_path('app/ai-panel.php');
    File::delete($path);
    if ($this->panelBackup !== null) {
        File::put($path, $this->panelBackup);
    }
    if (app()->configurationIsCached()) {
        Artisan::call('config:clear');
    }
});

function aiModelPayload(array $overrides = []): array
{
    return array_merge([
        'add_mode' => 'custom',
        'name' => 'Test Model',
        'provider' => 'openai',
        'model_key' => 'test-model-key',
        'provider_api_key' => '',
        'capabilities' => ['text', 'chat'],
        'is_default' => [],
        'is_active' => true,
    ], $overrides);
}

// ---------------------------------------------------------------- AI settings

it('renders the AI settings page without leaking keys', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.ai.settings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ai/Settings')
            ->has('settings.models')
            ->has('settings.request_timeout')
            ->has('providers.0', fn (Assert $p) => $p->hasAll(['slug', 'has_key', 'has_url', 'url'])->missing('key'))
            ->has('providerLabels')
            ->has('capabilityLabels')
            ->has('panelPath'));
});

it('saves AI settings to the panel file', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.ai.settings.update'), [
            'default' => 'openai',
            'default_for_images' => 'openai',
            'default_for_audio' => 'openai',
            'default_for_embeddings' => 'openai',
            'request_timeout' => 120,
            'models' => ['text' => 'm-text', 'chat' => 'm-chat', 'structured' => 'm-s', 'image' => 'm-i', 'embeddings' => 'm-e', 'audio' => 'm-a'],
            'providers' => ['openai' => ['key' => 'sk-secret']],
        ])
        ->assertRedirect(route('admin.ai.settings.index'))
        ->assertSessionHas('success');

    $panel = app(AiPanelConfigService::class)->readPanelForAdmin();
    expect($panel['request_timeout'])->toBe(120)
        ->and($panel['models']['chat'])->toBe('m-chat')
        ->and($panel['providers']['openai']['has_key'] ?? false)->toBeTrue();
});

it('validates AI settings inline', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.ai.settings.index'))
        ->put(route('admin.ai.settings.update'), ['default' => 'openai', 'request_timeout' => 5])
        ->assertSessionHasErrors(['request_timeout', 'models.text']);
});

// ---------------------------------------------------------------- AI models

it('lists, edits, updates and deletes AI models', function () {
    $this->actingAs($this->admin)->post(route('admin.ai.models.store'), aiModelPayload())
        ->assertRedirect(route('admin.ai.models.index'));

    $service = app(AiPanelConfigService::class);
    $id = $service->findRegistryByProviderAndKey('openai', 'test-model-key')['id'];

    $this->get(route('admin.ai.models.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ai/Models/Index')
            ->has('registry', 1)
            ->where('registry.0.name', 'Test Model')
            ->where('registry.0.capabilities', ['text', 'chat'])
            ->where('stats.total', 1)
            ->where('stats.active', 1));

    $this->get(route('admin.ai.models.create', ['mode' => 'catalog']))
        ->assertInertia(fn (Assert $page) => $page->component('Ai/Models/Form')->where('mode', 'catalog')->has('catalog.openai'));

    $this->get(route('admin.ai.models.edit', $id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ai/Models/Form')
            ->where('mode', 'edit')
            ->where('entry.id', (string) $id)
            ->where('entry.model_key', 'test-model-key'));

    $this->put(route('admin.ai.models.update', $id), aiModelPayload(['name' => 'Renamed', 'is_active' => false]))
        ->assertRedirect(route('admin.ai.models.index'));

    $entry = $service->findRegistryModel($id);
    expect($entry['name'])->toBe('Renamed')->and($entry['is_active'])->toBeFalse();

    $this->delete(route('admin.ai.models.destroy', $id))->assertRedirect(route('admin.ai.models.index'));
    expect($service->findRegistryModel($id))->toBeNull();
});

it('requires at least one capability for a model', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.ai.models.store'), aiModelPayload(['capabilities' => []]))
        ->assertSessionHasErrors('capabilities');
});

// ---------------------------------------------------------------- Site settings

it('renders and updates site settings', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.settings.site.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Site')
            ->has('sections', 2)
            ->where('sections.0.id', 'contact')
            ->where('activeSection', 'contact')
            ->has('settings.site_email')
            ->has('settings.telegram_url'));

    $this->put(route('admin.settings.site.update'), [
        'site_email' => 'hello@example.com',
        'telegram_url' => 'https://t.me/example',
        '_active_section' => 'social',
    ])
        ->assertRedirect(route('admin.settings.site.index'))
        ->assertSessionHas('success');

    $settings = app(SiteSettingsService::class)->getSettings();
    expect($settings['site_email'])->toBe('hello@example.com')
        ->and($settings['telegram_url'])->toBe('https://t.me/example');

    // The saved tab is re-opened after the redirect.
    $this->get(route('admin.settings.site.index'))
        ->assertInertia(fn (Assert $page) => $page->where('activeSection', 'social'));
});

it('validates site settings', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.site.update'), ['site_email' => 'not-an-email'])
        ->assertSessionHasErrors('site_email');
});

// ---------------------------------------------------------------- Email settings

function emailPayload(array $overrides = []): array
{
    return array_merge([
        'provider' => 'gmail',
        'mail_host' => 'smtp.gmail.com',
        'mail_port' => '587',
        'mail_username' => 'me@example.com',
        'mail_password' => 'secret',
        'mail_encryption' => 'tls',
        'mail_from_address' => 'noreply@example.com',
        'mail_from_name' => 'App',
    ], $overrides);
}

it('renders the email settings pages', function () {
    $setting = EmailSetting::create(emailPayload() + ['mail_mailer' => 'smtp', 'is_active' => true]);

    $this->actingAs($this->admin)
        ->get(route('admin.settings.email.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Email/Index')
            ->has('settings', 1)
            ->where('settings.0.provider_name', 'Gmail')
            ->where('settings.0.mail_encryption', 'TLS')
            ->where('activeSettings.mail_from_address', 'noreply@example.com')
            ->where('stats.active', 1));

    $this->get(route('admin.settings.email.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/Email/Form')->has('providers.gmail')->missing('emailSetting'));

    $this->get(route('admin.settings.email.edit', $setting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Email/Form')
            ->where('emailSetting.id', $setting->id)
            ->where('emailSetting.is_active', true)
            ->missing('emailSetting.mail_password'));
});

it('stores, updates, activates and deletes email settings', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.settings.email.store'), emailPayload())
        ->assertRedirect(route('admin.settings.email.index'));

    $setting = EmailSetting::firstOrFail();
    expect($setting->is_active)->toBeFalse();

    $this->put(route('admin.settings.email.update', $setting), emailPayload(['mail_host' => 'smtp.other.com', 'mail_password' => '']))
        ->assertRedirect(route('admin.settings.email.index'));
    $setting->refresh();
    expect($setting->mail_host)->toBe('smtp.other.com')->and($setting->mail_password)->toBe('secret');

    $this->post(route('admin.settings.email.activate', $setting))->assertSessionHas('success');
    expect($setting->fresh()->is_active)->toBeTrue();

    // Active settings cannot be deleted.
    $this->delete(route('admin.settings.email.destroy', $setting))->assertSessionHas('error');

    $setting->refresh()->update(['is_active' => false]);
    $this->delete(route('admin.settings.email.destroy', $setting))->assertRedirect(route('admin.settings.email.index'));
    expect(EmailSetting::count())->toBe(0);
});

it('validates email settings inline', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.settings.email.store'), emailPayload(['mail_from_address' => 'bad', 'mail_password' => '']))
        ->assertSessionHasErrors(['mail_from_address', 'mail_password']);
});
