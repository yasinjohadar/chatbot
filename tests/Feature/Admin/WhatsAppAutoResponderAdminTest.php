<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
});

it('shows and saves the auto-responder settings without exposing the search key', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_search_api_key' => 'secret-key']);

    $this->actingAs($this->admin)->get(route('admin.whatsapp-settings.index'))
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Settings')
            ->where('settings.auto_reply_search_api_key', '')
            ->where('hasSearchKey', true)
            ->where('settings.auto_reply_private_enabled', true));

    $this->actingAs($this->admin)->post(route('admin.whatsapp-settings.update'), [
        'auto_reply_groups_enabled' => true,
        'auto_reply_allowed_groups' => "111@g.us\n222@g.us",
        'auto_reply_tech_web_domains' => "laravel.com\nphp.net",
        'auto_reply_search_provider' => 'tavily',
        'auto_reply_search_api_key' => '',
        'auto_reply_staff_pause_minutes' => 30,
    ])->assertRedirect();

    $settings = app(WhatsAppSettingsService::class)->getSettings();
    expect($settings['auto_reply_groups_enabled'])->toBeTrue()
        ->and($settings['auto_reply_allowed_groups'])->toBe(['111@g.us', '222@g.us'])
        ->and($settings['auto_reply_tech_web_domains'])->toBe(['laravel.com', 'php.net'])
        ->and($settings['auto_reply_staff_pause_minutes'])->toBe(30)
        // Empty key field keeps the saved key.
        ->and($settings['auto_reply_search_api_key'])->toBe('secret-key');
});

it('runs a test reply without sending anything', function () {
    WhatsAppAssistant::fake(['جواب تجريبي']);

    $this->actingAs($this->admin)
        ->postJson(route('admin.whatsapp-settings.test-reply'), ['question' => 'سؤال', 'mode' => 'technical'])
        ->assertOk()
        ->assertJsonPath('text', 'جواب تجريبي')
        ->assertJsonPath('handoff', false);
});

it('lists paused chats and resumes the bot', function () {
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false, 'Ali');
    $chat->requestHandoff('طلب موظف', now()->addDay());

    $this->actingAs($this->admin)->get(route('admin.whatsapp-chats.index', ['filter' => 'handoff']))
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Chats')
            ->has('chats.data', 1)
            ->where('chats.data.0.paused_reason', 'handoff')
            ->where('chats.data.0.paused', false)
            ->where('chats.data.0.awaiting_human', true)
            ->where('stats.paused', 0)
            ->where('stats.handoff', 1)
            ->where('awaitingHuman', 1));

    $this->actingAs($this->admin)->post(route('admin.whatsapp-chats.resume', $chat))->assertSessionHas('success');

    expect($chat->fresh()->isBotPaused())->toBeFalse()->and($chat->fresh()->handoff_requested_at)->toBeNull();
});

it('shows the inbox with the selected conversation', function () {
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false, 'Ali');
    $contact = App\Models\WhatsAppContact::findOrCreateByWaId('963911111111@s.whatsapp.net');
    $chat->messages()->create(['direction' => 'inbound', 'contact_id' => $contact->id, 'source' => 'contact', 'type' => 'text', 'body' => 'مرحبا', 'status' => 'delivered']);
    $chat->messages()->create(['direction' => 'outbound', 'contact_id' => $contact->id, 'source' => 'bot', 'type' => 'text', 'body' => 'أهلاً بك', 'status' => 'sent']);
    $chat->update(['last_message_at' => now()]);

    $this->actingAs($this->admin)->get(route('admin.whatsapp-chats.inbox', ['chat' => $chat->id]))
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Inbox')
            ->has('chats', 1)
            ->where('selected.title', 'Ali')
            ->has('messages', 2)
            ->where('messages.1.source', 'bot'));
});

it('sends a staff reply from the inbox and steps the bot aside', function () {
    Illuminate\Support\Facades\Http::fake(['evo.test/*' => Illuminate\Support\Facades\Http::response(['key' => ['id' => 'STAFF-1']], 201)]);
    app(WhatsAppSettingsService::class)->updateSettings([
        'evolution_base_url' => 'https://evo.test', 'evolution_api_key' => 'k', 'evolution_instance_name' => 'support',
        'delay_between_messages' => '0', 'random_delay_enabled' => 'false', 'auto_reply_staff_pause_minutes' => '30',
    ]);
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false, 'Ali');
    $chat->requestHandoff('طلب موظف', now()->addDay());

    $this->actingAs($this->admin)->post(route('admin.whatsapp-chats.send', $chat), ['body' => 'أهلاً، معك أحمد'])->assertRedirect();

    $chat->refresh();
    $sent = $chat->messages()->first();
    expect($sent->source)->toBe('staff')
        ->and($sent->meta_message_id)->toBe('STAFF-1')
        ->and($chat->paused_reason)->toBe('staff')
        ->and($chat->handoff_requested_at)->toBeNull()
        // Its fromMe echo must not be mistaken for someone typing on the phone.
        ->and(app(App\Services\WhatsApp\AutoResponder\SentMessageRegistry::class)->wasSentByApi('STAFF-1'))->toBeTrue();
});

it('saves the audience of a knowledge source', function () {
    Illuminate\Support\Facades\Queue::fake();

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.sources.store'), [
        'name' => 'Laravel docs', 'type' => 'site', 'source_uri' => 'https://laravel.com/docs', 'audience' => 'technical',
    ])->assertRedirect();

    expect(App\Models\BotKnowledgeSource::first()->audience)->toBe('technical');
});

function fakeAiPanel(array $registry, array $providers = []): void
{
    test()->partialMock(App\Services\Ai\AiPanelConfigService::class, function ($mock) use ($registry, $providers) {
        $mock->shouldReceive('readPanel')->andReturn(['registry' => $registry, 'providers' => $providers]);
    });
}

it('lists the active chat models as reply model choices, flagging missing keys', function () {
    fakeAiPanel([
        ['id' => 'claude', 'name' => 'Claude Sonnet 5.5', 'provider' => 'anthropic', 'model_key' => 'claude-sonnet-5-5', 'capabilities' => ['text', 'chat'], 'is_active' => true],
        ['id' => 'gemini', 'name' => 'Gemini', 'provider' => 'gemini', 'model_key' => 'gemini-2.0-flash', 'capabilities' => ['chat'], 'is_active' => true],
        ['id' => 'off', 'name' => 'Off', 'provider' => 'openai', 'model_key' => 'gpt-4o', 'capabilities' => ['chat'], 'is_active' => false],
        ['id' => 'img', 'name' => 'Image', 'provider' => 'openai', 'model_key' => 'gpt-image-1', 'capabilities' => ['image'], 'is_active' => true],
    ], ['anthropic' => ['driver' => 'anthropic', 'key' => 'sk-ant-test']]);
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_ai_model_id' => 'deleted-model']);

    $this->actingAs($this->admin)->get(route('admin.whatsapp-settings.index'))
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Settings')
            ->has('replyModels', 2)
            ->where('replyModels.0.id', 'claude')
            ->where('replyModels.0.provider_label', 'Anthropic')
            ->where('replyModels.0.has_key', true)
            ->where('replyModels.1.has_key', false)
            ->has('defaultReplyModel.model_key')
            ->where('selectedReplyModelMissing', true));
});

it('saves the chosen reply model and rejects unknown or disabled ones', function () {
    fakeAiPanel([
        ['id' => 'claude', 'name' => 'Claude', 'provider' => 'anthropic', 'model_key' => 'claude-sonnet-5-5', 'capabilities' => ['chat'], 'is_active' => true],
        ['id' => 'off', 'name' => 'Off', 'provider' => 'openai', 'model_key' => 'gpt-4o', 'capabilities' => ['chat'], 'is_active' => false],
    ]);
    $service = app(WhatsAppSettingsService::class);

    $this->actingAs($this->admin)->post(route('admin.whatsapp-settings.update'), ['auto_reply_ai_model_id' => 'claude'])->assertSessionHasNoErrors();
    expect($service->getSettings()['auto_reply_ai_model_id'])->toBe('claude');

    foreach (['off', 'missing'] as $bad) {
        $this->actingAs($this->admin)->post(route('admin.whatsapp-settings.update'), ['auto_reply_ai_model_id' => $bad])->assertSessionHasErrors('auto_reply_ai_model_id');
    }
    expect($service->getSettings()['auto_reply_ai_model_id'])->toBe('claude');

    $this->actingAs($this->admin)->post(route('admin.whatsapp-settings.update'), ['auto_reply_ai_model_id' => ''])->assertSessionHasNoErrors();
    expect($service->getSettings()['auto_reply_ai_model_id'])->toBe('');
});

it('previews a test reply as the messages and files that would be sent', function () {
    $code = implode("\n", range(1, 30));
    WhatsAppAssistant::fake(["الحل:\n\n```js\n{$code}\n```"]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.whatsapp-settings.test-reply'), ['question' => 'سؤال', 'mode' => 'technical'])
        ->assertOk()
        ->assertJsonPath('parts.0.type', 'text')
        ->assertJsonPath('parts.1.type', 'document')
        ->assertJsonPath('parts.1.file_name', 'solution.js');
});

it('validates the code-file threshold and the technical effort', function () {
    $this->actingAs($this->admin)->post(route('admin.whatsapp-settings.update'), ['auto_reply_code_file_min_lines' => 2, 'auto_reply_tech_effort' => 'max'])
        ->assertSessionHasErrors(['auto_reply_code_file_min_lines', 'auto_reply_tech_effort']);

    $this->actingAs($this->admin)->post(route('admin.whatsapp-settings.update'), ['auto_reply_code_file_min_lines' => 40, 'auto_reply_tech_effort' => 'medium'])
        ->assertSessionHasNoErrors();

    $settings = app(WhatsAppSettingsService::class)->getAutoReplySettings();
    expect($settings['auto_reply_code_file_min_lines'])->toBe(40)->and($settings['auto_reply_tech_effort'])->toBe('medium');
});

it('does not count test replies in the bot stats', function () {
    WhatsAppAssistant::fake(['جواب']);

    $this->actingAs($this->admin)->postJson(route('admin.whatsapp-settings.test-reply'), ['question' => 'سؤال', 'mode' => 'customer'])->assertOk();

    expect(App\Models\WhatsAppBotRun::count())->toBe(0);
});
