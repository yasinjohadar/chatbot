<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Ai\Tools\DomainAllowList;
use App\Ai\Tools\RequestHumanHandoff;
use App\Ai\Tools\ToolActivity;
use App\Models\BotKnowledgeChunk;
use App\Models\BotKnowledgePage;
use App\Models\BotKnowledgeSource;
use App\Models\WhatsAppChat;
use App\Services\BotKnowledge\EmbeddingService;
use App\Services\BotKnowledge\KnowledgeRetriever;
use App\Services\WhatsApp\AutoResponder\AssistantRunner;
use Laravel\Ai\Providers\Tools\WebSearch;
use Laravel\Ai\Tools\Request;

/** Names of the tools the assistant was given in the last prompt. */
function promptedTools(): array
{
    $names = [];
    WhatsAppAssistant::assertPrompted(function ($prompt) use (&$names) {
        $names = collect($prompt->agent->tools())->map(fn ($t) => $t instanceof WebSearch ? 'web_search:'.implode(',', $t->allowedDomains) : $t->name())->all();

        return true;
    });

    return $names;
}

function runAssistant(string $mode, array $settings): void
{
    config(['ai.default' => $settings['provider'] ?? 'openai']);
    app(AssistantRunner::class)->reply($mode, 'سؤال', [], $settings + ['auto_reply_web_search_enabled' => true]);
}

beforeEach(fn () => WhatsAppAssistant::fake(['جواب']));

it('gives the customer assistant marketing facts and handoff, restricted web search to official sites', function () {
    runAssistant(AssistantRunner::MODE_CUSTOMER, ['auto_reply_customer_web_domains' => ['example.edu']]);

    expect(promptedTools())->toBe(['search_knowledge_base', 'web_search:example.edu', 'get_marketing_facts', 'request_human_handoff']);
});

it('never lets the customer assistant search the open web', function () {
    runAssistant(AssistantRunner::MODE_CUSTOMER, ['auto_reply_customer_web_domains' => []]);

    expect(promptedTools())->toBe(['search_knowledge_base', 'get_marketing_facts', 'request_human_handoff']);
});

it('gives the technical assistant knowledge + open web, but no prices and no handoff', function () {
    runAssistant(AssistantRunner::MODE_TECHNICAL, ['auto_reply_tech_web_domains' => []]);

    expect(promptedTools())->toBe(['search_knowledge_base', 'web_search:']);
});

it('falls back to Tavily search + page fetch for providers without built-in web search', function () {
    runAssistant(AssistantRunner::MODE_TECHNICAL, [
        'provider' => 'groq',
        'auto_reply_search_provider' => 'tavily',
        'auto_reply_search_api_key' => 'tvly-key',
    ]);

    expect(promptedTools())->toBe(['search_knowledge_base', 'search_web', 'fetch_page']);
});

it('pauses the chat for a human when the handoff tool runs', function () {
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false);
    $activity = new ToolActivity;

    (new RequestHumanHandoff($chat, 24, $activity))->handle(new Request(['reason' => 'طلب موظف']));

    $chat->refresh();
    expect($activity->handoffRequested)->toBeTrue()
        ->and($chat->paused_reason)->toBe('handoff')
        ->and($chat->bot_paused_until->diffInHours(now(), true))->toBeGreaterThan(23)
        ->and(WhatsAppChat::awaitingHuman()->count())->toBe(1);
});

it('keeps knowledge sources within their audience and skips vectors from another embedding model', function () {
    $this->mock(EmbeddingService::class, function ($mock) {
        $mock->shouldReceive('embed')->andReturn([1.0, 0.0]);
        $mock->shouldReceive('cosineSimilarity')->andReturnUsing(fn ($a, $b) => $b[0] ?? 0.0);
    });

    $make = function (string $audience, array $vector, string $text) {
        $source = BotKnowledgeSource::create(['name' => $audience, 'type' => 'url', 'source_uri' => 'https://x.test', 'audience' => $audience, 'is_active' => true, 'sync_status' => 'ready']);
        $page = BotKnowledgePage::create(['bot_knowledge_source_id' => $source->id, 'url' => 'https://x.test', 'content' => $text, 'content_hash' => md5($text), 'status' => 'ready']);
        BotKnowledgeChunk::create(['bot_knowledge_source_id' => $source->id, 'bot_knowledge_page_id' => $page->id, 'chunk_index' => 0, 'content' => $text, 'embedding' => $vector]);
    };
    $make('customer', [0.9, 0.1], 'customer-only');
    $make('technical', [0.8, 0.2], 'tech-only');
    $make('both', [0.7, 0.3], 'shared');
    $make('technical', [0.99, 0.0, 0.0], 'old-model');

    $tech = app(KnowledgeRetriever::class)->retrieve('q', 10, 0.1, 'technical')->pluck('content')->all();

    expect($tech)->toBe(['tech-only', 'shared']);
});

it('matches allowed domains including subdomains, and blocks private hosts', function () {
    expect(DomainAllowList::allows(['laravel.com'], 'https://docs.laravel.com/x'))->toBeTrue()
        ->and(DomainAllowList::allows(['laravel.com'], 'https://evil-laravel.com'))->toBeFalse()
        ->and(DomainAllowList::allows([], 'https://anything.org'))->toBeTrue()
        ->and(DomainAllowList::isPrivateHost('http://127.0.0.1/admin'))->toBeTrue()
        ->and(DomainAllowList::isPrivateHost('http://localhost'))->toBeTrue();
});
