<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Jobs\ProcessWhatsAppAutoReplyJob;
use App\Jobs\ProcessWhatsAppWebhookEventJob;
use App\Models\EvolutionInstance;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\AutoReply\BusinessHours;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;

const W_CUSTOMER = '963955555555@s.whatsapp.net';

beforeEach(function () {
    Queue::fake();
    Http::preventStrayRequests();
    Http::fake(['evo.test/*' => Http::response(['key' => ['id' => 'SENT-'.uniqid()]], 201)]);

    app(WhatsAppSettingsService::class)->updateSettings([
        'whatsapp_enabled' => 'true', 'auto_reply' => 'true', 'auto_reply_use_ai' => 'true',
        'auto_reply_initial_delay_min' => '0', 'auto_reply_initial_delay_max' => '0', 'auto_reply_typing_duration' => '0',
        'auto_reply_contact_cooldown' => '1', 'delay_between_messages' => '0', 'random_delay_enabled' => 'false',
        'evolution_base_url' => 'https://evo.test', 'evolution_api_key' => 'key', 'evolution_instance_name' => 'support', 'evolution_rotation_enabled' => 'false',
        'auto_reply_welcome_enabled' => 'true', 'auto_reply_welcome_message' => 'أهلاً بك في المعهد',
        'auto_reply_menu_enabled' => 'true', 'auto_reply_menu_items' => "التسجيل والقبول\nالرسوم\nالتحدث مع موظف",
    ]);
    EvolutionInstance::create(['instance_name' => 'support', 'owner_jid' => '963900000000@s.whatsapp.net', 'connection_status' => 'open']);
});

function customerSays(string $id, string $text): void
{
    Illuminate\Support\Facades\Cache::flush(); // clear the previous reply's cooldown
    $event = WhatsAppWebhookEvent::create(['event_id' => uniqid('evt', true), 'payload' => ['event' => 'messages.upsert', 'instance' => 'support', 'data' => [
        'key' => ['remoteJid' => W_CUSTOMER, 'fromMe' => false, 'id' => $id], 'pushName' => 'Omar', 'message' => ['conversation' => $text], 'messageTimestamp' => now()->getTimestamp(),
    ]]]);
    (new ProcessWhatsAppWebhookEventJob($event))->handle(app(App\Services\WhatsApp\WebhookParser::class), app(WhatsAppAutoReplyService::class));

    $key = null;
    Queue::assertPushed(ProcessWhatsAppAutoReplyJob::class, function ($job) use (&$key) {
        $key = $job->conversationKey;

        return true;
    });
    app(WhatsAppAutoReplyService::class)->processConversation($key);
}

/** Texts sent with sendText, in order. */
function sentTexts(): array
{
    return Http::recorded()->filter(fn ($pair) => str_contains($pair[0]->url(), '/message/sendText/'))->map(fn ($pair) => $pair[0]['text'])->values()->all();
}

it('greets a new contact with the welcome and menu, and stops there for a bare greeting', function () {
    WhatsAppAssistant::fake(['لن يُستدعى']);

    customerSays('W1', 'السلام عليكم!');

    expect(sentTexts())->toHaveCount(1)
        ->and(sentTexts()[0])->toContain('أهلاً بك في المعهد')->toContain('1. التسجيل والقبول')->toContain('3. التحدث مع موظف');
    WhatsAppAssistant::assertNeverPrompted();
});

it('welcomes and then answers a real first question', function () {
    WhatsAppAssistant::fake(['الرسوم 100 دولار.']);

    customerSays('W2', 'كم الرسوم؟');

    expect(sentTexts())->toHaveCount(2)
        ->and(sentTexts()[0])->toContain('أهلاً بك في المعهد')
        ->and(sentTexts()[1])->toBe('الرسوم 100 دولار.');
});

it('does not welcome again in an ongoing conversation, answers a menu number as its topic, and shows the menu on "0"', function () {
    WhatsAppAssistant::fake(['أول', 'عن التسجيل']);
    customerSays('W3', 'سؤال أول؟');
    Http::fake(['evo.test/*' => Http::response(['key' => ['id' => 'SENT-'.uniqid()]], 201)]); // reset recordings

    customerSays('W4', '١');
    WhatsAppAssistant::assertPrompted(fn ($prompt) => $prompt->prompt === 'التسجيل والقبول');
    expect(collect(sentTexts())->contains(fn ($t) => str_contains($t, 'أهلاً بك في المعهد')))->toBeFalse();

    customerSays('W5', 'القائمة');
    expect(collect(sentTexts())->last())->toStartWith('اختر رقماً')->toContain('2. الرسوم');
});

it('welcomes again after a long silence', function () {
    WhatsAppAssistant::fake(['جواب', 'جواب']);
    customerSays('W6', 'سؤال؟');
    Carbon::setTestNow(now()->addDays(31));
    Http::fake(['evo.test/*' => Http::response(['key' => ['id' => 'SENT-'.uniqid()]], 201)]);

    customerSays('W7', 'مرحبا');

    expect(sentTexts()[0])->toContain('أهلاً بك في المعهد');
    Carbon::setTestNow();
});

describe('business hours', function () {
    // Sunday–Thursday 09:00–17:00 in Damascus (UTC+3).
    beforeEach(function () {
        app(WhatsAppSettingsService::class)->updateSettings([
            'auto_reply_welcome_enabled' => 'false',
            'auto_reply_hours_enabled' => 'true',
            'auto_reply_hours' => json_encode(BusinessHours::DEFAULT_SCHEDULE),
            'auto_reply_hours_timezone' => 'Asia/Damascus',
            'auto_reply_offhours_message' => 'الفريق خارج الدوام وسيتواصل معك {next_opening}.',
        ]);
    });

    it('knows when the team is open and when it is back', function () {
        $hours = BusinessHours::fromSettings(app(WhatsAppSettingsService::class)->getAutoReplySettings());

        $thursdayNight = Carbon::parse('2026-12-17 20:00', 'Asia/Damascus');      // Thursday
        expect($hours->isOpen(Carbon::parse('2026-12-17 10:00', 'Asia/Damascus')))->toBeTrue()
            ->and($hours->isOpen($thursdayNight))->toBeFalse()
            ->and($hours->isOpen(Carbon::parse('2026-12-18 10:00', 'Asia/Damascus')))->toBeFalse() // Friday
            ->and($hours->describeNextOpening($thursdayNight))->toBe('يوم الأحد الساعة 09:00')
            ->and($hours->describeNextOpening(Carbon::parse('2026-12-20 07:00', 'Asia/Damascus')))->toBe('اليوم الساعة 09:00');
    });

    it('tells the customer when the team is back on an off-hours handoff', function () {
        Carbon::setTestNow(Carbon::parse('2026-12-17 20:00', 'Asia/Damascus'));
        $settings = app(WhatsAppSettingsService::class)->getAutoReplySettings();

        expect(WhatsAppAutoReplyService::handoffMessage($settings))->toBe('الفريق خارج الدوام وسيتواصل معك يوم الأحد الساعة 09:00.')
            ->and(app(WhatsAppAutoReplyPromptBuilder::class)->buildAgentInstructions('customer', $settings, 'سؤال', false))->toContain('خارج ساعات دوام الفريق')
            ->and(app(WhatsAppAutoReplyPromptBuilder::class)->buildAgentInstructions('technical', $settings, 'سؤال', false))->not->toContain('خارج ساعات دوام');

        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Damascus'));
        expect(WhatsAppAutoReplyService::handoffMessage($settings))->toBe('شكراً لتواصلك، سيتواصل معك أحد أعضاء الفريق قريباً.');
        Carbon::setTestNow();
    });

    it('leaves private chats to staff during working hours in "outside only" mode', function () {
        app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_hours_mode' => 'outside_only']);
        $service = app(WhatsAppAutoReplyService::class);
        $chat = WhatsAppChat::forJid('support', W_CUSTOMER, false);
        $contact = App\Models\WhatsAppContact::findOrCreateByWaId(W_CUSTOMER);
        $message = $chat->messages()->create(['direction' => 'inbound', 'contact_id' => $contact->id, 'source' => 'contact', 'type' => 'text', 'body' => 'سؤال', 'status' => 'delivered', 'payload' => ['evolution_instance_name' => 'support']]);

        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Damascus'));
        expect($service->passesInboundGate($message->fresh('chat')))->toBeFalse();

        Carbon::setTestNow(Carbon::parse('2026-12-17 20:00', 'Asia/Damascus'));
        expect($service->passesInboundGate($message->fresh('chat')))->toBeTrue();
        Carbon::setTestNow();
    });
});

it('saves the welcome, menu and working hours from the settings page', function () {
    $this->withoutVite();
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    $hours = BusinessHours::DEFAULT_SCHEDULE;
    $hours[5] = ['open' => true, 'from' => '10:00', 'to' => '14:00'];

    $this->actingAs($admin)->post(route('admin.whatsapp-settings.update'), [
        'auto_reply_welcome_enabled' => true,
        'auto_reply_menu_items' => "أ, ب\nج",
        'auto_reply_hours_enabled' => true,
        'auto_reply_hours' => $hours,
        'auto_reply_hours_timezone' => 'Asia/Riyadh',
        'auto_reply_hours_mode' => 'outside_only',
    ])->assertSessionHasNoErrors();

    $settings = app(WhatsAppSettingsService::class)->getAutoReplySettings();
    expect($settings['auto_reply_menu_items'])->toBe(['أ, ب', 'ج'])
        ->and($settings['auto_reply_hours'][5])->toBe(['open' => true, 'from' => '10:00', 'to' => '14:00'])
        ->and($settings['auto_reply_hours_timezone'])->toBe('Asia/Riyadh')
        ->and($settings['auto_reply_hours_mode'])->toBe('outside_only');

    $hours[1] = ['open' => true, 'from' => '17:00', 'to' => '09:00'];
    $this->actingAs($admin)->post(route('admin.whatsapp-settings.update'), ['auto_reply_hours' => $hours])
        ->assertSessionHasErrors('auto_reply_hours.1.to');
});
