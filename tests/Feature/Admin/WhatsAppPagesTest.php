<?php

use App\Models\EvolutionInstance;
use App\Models\User;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\Evolution\EvolutionRotatingSendService;
use App\Services\WhatsApp\WhatsAppOutboundSendService;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();

    // Never reach a real Evolution server from tests.
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response([], 200)]);

    // All WhatsApp / Evolution routes are behind `role:admin`.
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
});

function waMessage(array $attributes = []): WhatsAppMessage
{
    $contact = WhatsAppContact::firstOrCreate(['wa_id' => '+905000000001'], ['name' => 'Test Contact']);

    return WhatsAppMessage::create([
        'direction' => 'outbound',
        'contact_id' => $contact->id,
        'type' => 'text',
        'body' => 'Hello there',
        'status' => 'failed',
        ...$attributes,
    ]);
}

// ---------------------------------------------------------------- Evolution pages

it('renders the Evolution settings page without leaking secrets', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['evolution_instance_name' => 'main', 'evolution_api_key' => 'super-secret']);
    EvolutionInstance::create(['instance_name' => 'main', 'connection_status' => 'open']);

    $this->actingAs($this->admin)
        ->get(route('admin.evolution-api.settings.index'))
        ->assertOk()
        ->assertDontSee('super-secret')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Evolution/Settings')
            ->where('settings.evolution_instance_name', 'main')
            ->where('hasApiKey', true)
            ->has('syncedInstances', 1)
            ->has('webhookUrl')
            ->missing('settings.evolution_api_key'));
});

it('saves Evolution settings', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.evolution-api.settings.update'), [
            'evolution_base_url' => 'https://evo.example.com/',
            'evolution_api_key' => 'key-123',
            'evolution_instance_name' => 'primary',
            'evolution_rotation_enabled' => false,
        ])
        ->assertRedirect(route('admin.evolution-api.settings.index'))
        ->assertSessionHas('success');

    $settings = app(WhatsAppSettingsService::class)->getSettings();
    expect($settings['evolution_base_url'])->toBe('https://evo.example.com')
        ->and($settings['evolution_rotation_enabled'])->toBeFalse()
        ->and(EvolutionInstance::where('instance_name', 'primary')->value('is_default'))->toBeTruthy();
});

it('validates Evolution settings inline', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.evolution-api.settings.update'), ['evolution_base_url' => 'not-a-url'])
        ->assertSessionHasErrors(['evolution_base_url', 'evolution_instance_name']);
});

it('lists Evolution instances with stats and the warning flash', function () {
    EvolutionInstance::create(['instance_name' => 'one', 'connection_status' => 'open', 'is_default' => true, 'rotation_enabled' => true]);
    EvolutionInstance::create(['instance_name' => 'two', 'connection_status' => 'close']);

    $this->actingAs($this->admin)
        ->withSession(['warning' => 'pool too small'])
        ->get(route('admin.evolution-api.instances.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Evolution/Instances/Index')
            ->has('instances', 2)
            ->where('instances.0.instance_name', 'one')
            ->where('instances.0.connected', true)
            ->where('connectedCount', 1)
            ->where('flash.warning', 'pool too small'));
});

it('adds, toggles, defaults and deletes manual instances', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.evolution-api.instances.register-bulk'), ['instance_names' => "alpha\nbeta gamma"])
        ->assertSessionHas('success');

    expect(EvolutionInstance::pluck('instance_name')->sort()->values()->all())->toBe(['alpha', 'beta gamma']);

    $this->actingAs($this->admin)
        ->post(route('admin.evolution-api.instances.toggle-rotation', ['instanceName' => 'beta gamma']))
        ->assertSessionHas('success');
    expect(EvolutionInstance::where('instance_name', 'beta gamma')->value('rotation_enabled'))->toBeFalsy();

    $this->actingAs($this->admin)
        ->post(route('admin.evolution-api.instances.set-default', ['instanceName' => 'alpha']))
        ->assertSessionHas('success');
    expect(EvolutionInstance::where('instance_name', 'alpha')->value('is_default'))->toBeTruthy();

    $this->actingAs($this->admin)
        ->delete(route('admin.evolution-api.instances.destroy', ['instanceName' => 'beta gamma']))
        ->assertRedirect(route('admin.evolution-api.instances.index'));
    expect(EvolutionInstance::where('instance_name', 'beta gamma')->exists())->toBeFalse();
});

it('renders the QR connect page', function () {
    EvolutionInstance::create(['instance_name' => 'with space', 'connection_status' => 'close', 'qr_code' => 'abc']);

    $this->actingAs($this->admin)
        ->get(route('admin.evolution-api.instances.connect', ['instanceName' => 'with space']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Evolution/Instances/Connect')
            ->where('instance.instance_name', 'with space')
            ->where('instance.connected', false)
            ->where('instance.qr_src', 'data:image/png;base64,abc'));
});

it('keeps the instance test-connection JSON endpoint', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.evolution-api.instances.test-connection'), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('instance_name');
});

it('renders the Evolution send pages', function (string $routeName, array $params, string $component) {
    $this->actingAs($this->admin)
        ->get(route($routeName, $params))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component)->has('instanceName'));
})->with([
    'text' => ['admin.evolution-api.send.text', [], 'Evolution/Send/Text'],
    'media' => ['admin.evolution-api.send.media', [], 'Evolution/Send/Media'],
    'advanced' => ['admin.evolution-api.send.advanced', ['type' => 'poll'], 'Evolution/Send/Advanced'],
]);

it('rejects unknown advanced send types', function () {
    $this->actingAs($this->admin)->get(route('admin.evolution-api.send.advanced', 'nope'))->assertNotFound();
});

it('sends an Evolution text message through the rotating sender', function () {
    $this->mock(EvolutionRotatingSendService::class, fn ($mock) => $mock
        ->shouldReceive('sendWithRotation')->once()->andReturn(['instance_name' => 'main']));

    $this->actingAs($this->admin)
        ->from(route('admin.evolution-api.send.text'))
        ->post(route('admin.evolution-api.send.text.store'), ['to' => '905000000001', 'text' => 'Hi'])
        ->assertRedirect(route('admin.evolution-api.send.text'))
        ->assertSessionHas('success');
});

it('renders the Evolution messages log', function () {
    waMessage();

    $this->actingAs($this->admin)
        ->get(route('admin.evolution-api.messages.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Evolution/Messages')
            ->has('messages.data', 1)
            ->where('messages.data.0.wa_id', '+905000000001'));
});

it('renders the webhook page and saves the public URL', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.evolution-api.webhook.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Evolution/Webhook')
            ->has('events')
            ->has('webhookPathSuffix')
            ->where('webhookEventsCount', 0));

    $this->actingAs($this->admin)
        ->post(route('admin.evolution-api.webhook.save-url'), ['evolution_webhook_base_url' => 'https://lms.example.com/'])
        ->assertSessionHas('success');

    expect(app(WhatsAppSettingsService::class)->getSettings()['evolution_webhook_base_url'])->toBe('https://lms.example.com');
});

// ---------------------------------------------------------------- WhatsApp pages

it('lists WhatsApp messages with filters', function () {
    waMessage(['body' => 'Findable body']);
    waMessage(['body' => 'Other', 'direction' => 'inbound', 'status' => 'read']);

    $this->actingAs($this->admin)
        ->get(route('admin.whatsapp-messages.index', ['search' => 'Findable']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('WhatsApp/Messages/Index')
            ->has('messages.data', 1)
            ->where('messages.data.0.body', 'Findable body')
            ->where('stats.total', 2)
            ->where('stats.filtered', 1)
            ->where('filters.search', 'Findable'));
});

it('shows a WhatsApp message', function () {
    $message = waMessage(['error' => ['message' => 'boom']]);

    $this->actingAs($this->admin)
        ->get(route('admin.whatsapp-messages.show', $message))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('WhatsApp/Messages/Show')
            ->where('message.id', $message->id)
            ->where('message.status', 'failed')
            ->where('message.error', fn ($error) => str_contains($error, 'boom')));
});

it('renders the send form and sends an individual message', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.whatsapp-messages.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Messages/Send'));

    $this->mock(WhatsAppOutboundSendService::class, fn ($mock) => $mock->shouldReceive('send')->once());

    $response = $this->actingAs($this->admin)->post(route('admin.whatsapp-messages.broadcast'), [
        'send_type' => 'individual',
        'student_id' => '',
        'to' => '+905000000002',
        'type' => 'text',
        'message' => 'Hello',
        'language' => 'ar',
    ]);

    $message = WhatsAppMessage::latest('id')->firstOrFail();
    $response->assertRedirect(route('admin.whatsapp-messages.show', $message));
    expect($message->body)->toBe('Hello');
});

it('validates the send form inline', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.whatsapp-messages.broadcast'), ['send_type' => 'individual', 'type' => 'text', 'to' => '0500'])
        ->assertSessionHasErrors(['to', 'message']);
});

it('retries a failed message', function () {
    $message = waMessage();
    $this->mock(WhatsAppOutboundSendService::class, fn ($mock) => $mock->shouldReceive('send')->once());

    $this->actingAs($this->admin)
        ->post(route('admin.whatsapp-messages.retry', $message))
        ->assertSessionHas('success');
});

it('keeps the JSON helpers used by the send form', function () {
    User::factory()->create(['name' => 'Phone Owner', 'phone' => '+905000000003']);

    $this->actingAs($this->admin)
        ->getJson(route('admin.whatsapp-messages.search-students', ['search' => 'Phone']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Phone Owner']);

    $this->actingAs($this->admin)
        ->getJson(route('admin.whatsapp-messages.broadcast.students-count'))
        ->assertOk()
        ->assertJsonStructure(['count']);
});

it('renders and saves WhatsApp settings', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['evolution_api_key' => 'super-secret']);

    $this->actingAs($this->admin)
        ->get(route('admin.whatsapp-settings.index'))
        ->assertOk()
        ->assertDontSee('super-secret')
        ->assertInertia(fn (Assert $page) => $page
            ->component('WhatsApp/Settings')
            ->has('settings.auto_reply_message')
            ->missing('settings.evolution_api_key'));

    $this->actingAs($this->admin)
        ->post(route('admin.whatsapp-settings.update'), [
            'whatsapp_enabled' => true,
            'auto_reply' => false,
            'auto_reply_use_ai' => true,
            'random_delay_enabled' => false,
            'timeout' => 45,
            'auto_reply_message' => 'Thanks!',
        ])
        ->assertRedirect(route('admin.whatsapp-settings.index'));

    $settings = app(WhatsAppSettingsService::class)->getSettings();
    expect($settings['whatsapp_enabled'])->toBeTrue()
        ->and($settings['auto_reply'])->toBeFalse()
        ->and($settings['auto_reply_use_ai'])->toBeTrue()
        ->and($settings['random_delay_enabled'])->toBeFalse()
        ->and($settings['timeout'])->toBe(45)
        ->and($settings['auto_reply_message'])->toBe('Thanks!');
});

it('forbids non-admins', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.whatsapp-messages.index'))
        ->assertForbidden();
});
