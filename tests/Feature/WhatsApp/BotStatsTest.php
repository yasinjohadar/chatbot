<?php

use App\Ai\Tools\ToolActivity;
use App\Models\User;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Services\Ai\AiPanelConfigService;
use App\Services\Ai\ModelPricing;
use App\Services\WhatsApp\AutoResponder\AssistantReply;
use App\Services\WhatsApp\AutoResponder\BotRunRecorder;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Responses\Data\Usage;
use Spatie\Permission\Models\Role;

function pricedPanel(): void
{
    test()->partialMock(AiPanelConfigService::class, function ($mock) {
        $mock->shouldReceive('readPanel')->andReturn(['registry' => [
            ['id' => 'claude', 'name' => 'Claude', 'provider' => 'anthropic', 'model_key' => 'claude-sonnet-5-5', 'capabilities' => ['chat'], 'is_active' => true,
                'price_input' => 2.0, 'price_output' => 10.0, 'price_cache_read' => 0.1, 'price_cache_write' => 2.5],
            ['id' => 'free', 'name' => 'Unpriced', 'provider' => 'groq', 'model_key' => 'llama', 'capabilities' => ['chat'], 'is_active' => true],
        ]]);
    });
}

function botReply(?string $text, string $model = 'claude-sonnet-5-5', string $provider = 'anthropic', bool $handoff = false, int $hits = 2): AssistantReply
{
    $activity = new ToolActivity;
    $activity->handoffRequested = $handoff;
    $activity->knowledgeHits = $hits;
    $activity->record('search_knowledge_base', 'q');

    return new AssistantReply($text, $activity, 'none', $text === null && ! $handoff ? 'boom' : null, $provider, $model,
        new Usage(promptTokens: 1000, completionTokens: 500, cacheReadInputTokens: 2000, cacheWriteInputTokens: 0, reasoningTokens: 300), 1234);
}

it('computes the approximate cost from the model prices', function () {
    pricedPanel();
    $usage = new Usage(promptTokens: 1000, completionTokens: 500, cacheReadInputTokens: 2000);

    // 1000×2 + 500×10 + 2000×0.1 = 7200 per 1M
    expect(app(ModelPricing::class)->cost('anthropic', 'claude-sonnet-5-5', $usage))->toBe(0.0072)
        ->and(app(ModelPricing::class)->cost('groq', 'llama', $usage))->toBeNull()
        ->and(app(ModelPricing::class)->cost('openai', 'unknown', $usage))->toBeNull();
});

it('records answered, failed and handoff runs with tokens, time and cost', function () {
    pricedPanel();
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false, 'Ali');
    $recorder = app(BotRunRecorder::class);

    $recorder->record($chat, null, 'customer', 'سؤال 1', botReply('جواب'));
    $recorder->record($chat, null, 'customer', 'سؤال 2', botReply(null));
    $recorder->record($chat, null, 'customer', 'سؤال 3', botReply('سيتواصل الفريق', handoff: true));
    $recorder->record($chat, null, 'customer', 'سؤال 4', botReply('جواب', 'llama', 'groq'));

    $runs = WhatsAppBotRun::orderBy('id')->get();
    expect($runs->pluck('outcome')->all())->toBe(['answered', 'failed', 'handoff', 'answered'])
        ->and($runs[0]->only(['input_tokens', 'output_tokens', 'cache_read_tokens', 'reasoning_tokens', 'duration_ms', 'knowledge_hits']))
        ->toBe(['input_tokens' => 1000, 'output_tokens' => 500, 'cache_read_tokens' => 2000, 'reasoning_tokens' => 300, 'duration_ms' => 1234, 'knowledge_hits' => 2])
        ->and($runs[0]->cost_usd)->toBe(0.0072)
        ->and($runs[0]->tools)->toBe(['search_knowledge_base'])
        ->and($runs[1]->error)->toBe('boom')
        ->and($runs[3]->cost_usd)->toBeNull();
});

it('never lets a logging failure escape', function () {
    $this->mock(ModelPricing::class)->shouldReceive('cost')->andThrow(new RuntimeException('pricing down'));
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false);

    app(BotRunRecorder::class)->record($chat, null, 'customer', 'q', botReply('جواب'));

    expect(WhatsAppBotRun::count())->toBe(0);
});

it('prunes runs older than 180 days', function () {
    WhatsAppBotRun::create(['mode' => 'customer', 'outcome' => 'answered', 'created_at' => now()->subDays(181)]);
    WhatsAppBotRun::create(['mode' => 'customer', 'outcome' => 'answered', 'created_at' => now()->subDays(10)]);

    $this->artisan('model:prune', ['--model' => [WhatsAppBotRun::class]])->assertSuccessful();

    expect(WhatsAppBotRun::count())->toBe(1);
});

describe('stats page', function () {
    beforeEach(function () {
        $this->withoutVite();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    });

    it('shows failures, per-model cost and workload for the period', function () {
        $chat = WhatsAppChat::forJid('support', '120363000000000001@g.us', true, 'Group');
        $run = fn (array $a) => WhatsAppBotRun::create([...['chat_id' => $chat->id, 'mode' => 'technical', 'is_group' => true, 'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'knowledge_hits' => 3, 'duration_ms' => 2000, 'cost_usd' => 0.01, 'outcome' => 'answered', 'question' => 'q'], ...$a]);
        $run([]);
        $run(['outcome' => 'failed', 'question' => 'لماذا يفشل composer؟', 'cost_usd' => null, 'duration_ms' => 0]);
        $run(['outcome' => 'answered', 'knowledge_hits' => 0, 'question' => 'ما هو Docker؟']);
        $run(['created_at' => now()->subDays(40), 'outcome' => 'failed']); // outside 30 days

        $contact = WhatsAppContact::findOrCreateByWaId('963922222222@s.whatsapp.net');
        $chat->messages()->create(['direction' => 'inbound', 'contact_id' => $contact->id, 'is_group' => true, 'source' => 'contact', 'type' => 'text', 'body' => 'سؤال', 'status' => 'delivered']);
        $chat->messages()->create(['direction' => 'outbound', 'contact_id' => $contact->id, 'is_group' => true, 'source' => 'bot', 'type' => 'text', 'body' => 'جواب', 'status' => 'sent']);

        $this->actingAs($this->admin)->get(route('admin.whatsapp-stats.index', ['period' => '30d']))
            ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Stats')
                ->where('period', '30d')
                ->where('failures.total', 3)
                ->where('failures.failed', 1)
                ->where('failures.no_knowledge', 1)
                ->where('failures.success_rate', 33.3)
                ->has('failures.rows', 2)
                ->where('models.rows.0.runs', 3)
                ->where('models.rows.0.unpriced', 1)
                ->where('models.total_cost', 0.02)
                ->where('models.avg_cost', 0.01)
                ->where('workload.inbound', 1)
                ->where('workload.inbound_groups', 1)
                ->where('workload.bot_replies', 1)
                ->has('workload.by_hour', 24));

        $this->actingAs($this->admin)->get(route('admin.whatsapp-stats.index', ['period' => '30d', 'reason' => 'no_knowledge']))
            ->assertInertia(fn (Assert $page) => $page->has('failures.rows', 1)->where('failures.rows.0.question', 'ما هو Docker؟')->where('failures.rows.0.reason', 'no_knowledge'));
    });

    it('is for admins only', function () {
        $this->actingAs(User::factory()->create())->get(route('admin.whatsapp-stats.index'))->assertForbidden();
    });
});
