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
