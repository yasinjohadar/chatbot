<?php

use App\Ai\Tools\SaveLead;
use App\Ai\Tools\ToolActivity;
use App\Models\EvolutionInstance;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppLead;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Tools\Request;
use Spatie\Permission\Models\Role;

const L_JID = '963966666666@s.whatsapp.net';

function leadChat(): WhatsAppChat
{
    WhatsAppContact::findOrCreateByWaId(L_JID, 'Lina');

    return WhatsAppChat::forJid('support', L_JID, false, 'Lina');
}

it('saves one lead per chat and updates it when the interest changes', function () {
    $chat = leadChat();
    $tool = new SaveLead($chat, new ToolActivity);

    $tool->handle(new Request(['interest' => 'دورة البرمجة', 'summary' => 'يسأل عن موعد البدء']));
    $tool->handle(new Request(['interest' => 'دورة الشبكات', 'name' => 'لينا']));

    $lead = WhatsAppLead::sole();
    expect($lead->only(['interest', 'summary', 'name', 'phone', 'status']))
        ->toBe(['interest' => 'دورة الشبكات', 'summary' => 'يسأل عن موعد البدء', 'name' => 'لينا', 'phone' => '963966666666', 'status' => 'new']);
});

it('saves nothing in a test reply or a group', function () {
    (new SaveLead(null, new ToolActivity))->handle(new Request(['interest' => 'x']));
    (new SaveLead(WhatsAppChat::forJid('support', '120363000000000001@g.us', true), new ToolActivity))->handle(new Request(['interest' => 'x']));

    expect(WhatsAppLead::count())->toBe(0);
});

describe('follow-ups', function () {
    beforeEach(function () {
        Http::preventStrayRequests();
        Http::fake(['evo.test/*' => Http::response(['key' => ['id' => 'SENT-'.uniqid()]], 201)]);
        app(WhatsAppSettingsService::class)->updateSettings([
            'whatsapp_enabled' => 'true', 'evolution_base_url' => 'https://evo.test', 'evolution_api_key' => 'key', 'evolution_instance_name' => 'support',
            'evolution_rotation_enabled' => 'false', 'delay_between_messages' => '0', 'random_delay_enabled' => 'false',
            'auto_reply_followup_enabled' => 'true', 'auto_reply_followup_days' => '3',
            'auto_reply_followup_message' => 'مرحباً {name}، هل ما زلت مهتماً بـ {interest}؟',
            'auto_reply_hours_timezone' => 'Asia/Damascus',
        ]);
        EvolutionInstance::create(['instance_name' => 'support', 'owner_jid' => '963900000000@s.whatsapp.net', 'connection_status' => 'open']);

        Carbon::setTestNow(Carbon::parse('2026-12-17 12:00', 'Asia/Damascus'));
        $this->chat = leadChat();
        $contact = WhatsAppContact::where('wa_id', L_JID)->first();
        $this->inbound = $this->chat->messages()->create(['direction' => 'inbound', 'contact_id' => $contact->id, 'source' => 'contact', 'type' => 'text', 'body' => 'كم الرسوم؟', 'status' => 'delivered']);
        $this->inbound->forceFill(['created_at' => now()->subDays(4)])->save();
        $this->lead = WhatsAppLead::create(['chat_id' => $this->chat->id, 'name' => 'Lina', 'interest' => 'دورة البرمجة', 'status' => 'new']);
    });

    afterEach(fn () => Carbon::setTestNow());

    $followups = fn () => Http::recorded()->filter(fn ($p) => str_contains($p[0]->url(), '/message/sendText/'))->count();

    it('sends exactly one follow-up to a quiet new lead', function () use ($followups) {
        $this->artisan('whatsapp:send-lead-followups')->assertSuccessful();
        $this->artisan('whatsapp:send-lead-followups')->assertSuccessful();

        expect($followups())->toBe(1)->and($this->lead->fresh()->follow_up_sent_at)->not->toBeNull();
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/message/sendText/support') && $r['text'] === 'مرحباً Lina، هل ما زلت مهتماً بـ دورة البرمجة؟');
    });

    it('skips leads that are too recent, too old, handled by staff, not new, paused, or outside 10:00–20:00', function () use ($followups) {
        $contact = WhatsAppContact::where('wa_id', L_JID)->first();
        $run = fn () => $this->artisan('whatsapp:send-lead-followups')->assertSuccessful();

        $this->inbound->forceFill(['created_at' => now()->subDays(1)])->save();   // too recent
        $run();
        $this->inbound->forceFill(['created_at' => now()->subDays(20)])->save();  // too old (beyond days + 7)
        $run();
        $this->inbound->forceFill(['created_at' => now()->subDays(4)])->save();

        $this->lead->update(['status' => 'contacted']);
        $run();
        $this->lead->update(['status' => 'new']);

        $staff = $this->chat->messages()->create(['direction' => 'outbound', 'contact_id' => $contact->id, 'source' => 'phone', 'type' => 'text', 'body' => 'أهلاً', 'status' => 'sent']);
        $run();
        $staff->delete();

        $this->chat->requestHandoff('طلب موظف', now()->addDay());
        $run();
        $this->chat->update(['handoff_requested_at' => null, 'bot_paused_until' => null, 'paused_reason' => null]);

        Carbon::setTestNow(Carbon::parse('2026-12-17 22:00', 'Asia/Damascus'));
        $run();

        expect($followups())->toBe(0);
    });

    it('does nothing while follow-ups are disabled', function () use ($followups) {
        app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_followup_enabled' => 'false']);

        $this->artisan('whatsapp:send-lead-followups')->assertSuccessful();

        expect($followups())->toBe(0);
    });
});

describe('leads page', function () {
    beforeEach(function () {
        $this->withoutVite();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $chat = leadChat();
        $this->lead = WhatsAppLead::create(['chat_id' => $chat->id, 'name' => 'Lina', 'phone' => '963966666666', 'interest' => 'دورة البرمجة', 'summary' => 'تسأل عن الرسوم']);
        WhatsAppLead::create(['chat_id' => WhatsAppChat::forJid('support', '963977777777@s.whatsapp.net', false)->id, 'name' => 'Sami', 'interest' => 'الشبكات', 'status' => 'enrolled']);
    });

    it('lists, filters, updates and exports leads', function () {
        $this->actingAs($this->admin)->get(route('admin.whatsapp-leads.index', ['status' => 'new']))
            ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Leads')
                ->has('leads.data', 1)
                ->where('leads.data.0.name', 'Lina')
                ->where('counts.new', 1)
                ->where('counts.enrolled', 1)
                ->has('interests', 2));

        $this->actingAs($this->admin)->get(route('admin.whatsapp-leads.index', ['q' => 'Sami']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1)->where('leads.data.0.status', 'enrolled'));

        $this->actingAs($this->admin)->patch(route('admin.whatsapp-leads.update', $this->lead), ['status' => 'contacted', 'notes' => 'اتصلنا بها'])->assertSessionHas('success');
        expect($this->lead->fresh()->only(['status', 'notes']))->toBe(['status' => 'contacted', 'notes' => 'اتصلنا بها']);

        $this->actingAs($this->admin)->patch(route('admin.whatsapp-leads.update', $this->lead), ['status' => 'weird'])->assertSessionHasErrors('status');

        $csv = $this->actingAs($this->admin)->get(route('admin.whatsapp-leads.export', ['status' => 'contacted']))->assertOk()->streamedContent();
        expect($csv)->toContain('Lina')->toContain('تم التواصل')->not->toContain('Sami');
    });

    it('is for admins only', function () {
        $this->actingAs(User::factory()->create())->get(route('admin.whatsapp-leads.index'))->assertForbidden();
    });
});
