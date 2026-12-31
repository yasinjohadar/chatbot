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

    expect(promptedTools())->toBe(['search_knowledge_base', 'web_search:example.edu', 'get_marketing_facts', 'request_human_handoff', 'save_lead']);
});

it('lets the customer assistant search the open web when no sites are listed', function () {
    runAssistant(AssistantRunner::MODE_CUSTOMER, ['auto_reply_customer_web_domains' => []]);

    expect(promptedTools())->toContain('web_search:');
});

it('keeps the customer assistant off the web when it may only use our own information', function () {
    runAssistant(AssistantRunner::MODE_CUSTOMER, ['auto_reply_customer_web_domains' => [], 'auto_reply_general_knowledge_enabled' => false]);

    expect(promptedTools())->toBe(['search_knowledge_base', 'get_marketing_facts', 'request_human_handoff', 'save_lead']);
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

it('puts the chat on the waiting list, without silencing the bot, when the handoff tool runs', function () {
    $chat = WhatsAppChat::forJid('support', '963911111111@s.whatsapp.net', false);
    $activity = new ToolActivity;

    (new RequestHumanHandoff($chat, 24, $activity))->handle(new Request(['reason' => 'طلب موظف']));

    $chat->refresh();
    expect($activity->handoffRequested)->toBeTrue()
        ->and($chat->paused_reason)->toBe('handoff')
        ->and($chat->isBotPaused())->toBeFalse()
        ->and($chat->isAwaitingHuman())->toBeTrue()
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

/** Model of the last prompt. */
function promptedModel(): string
{
    $model = '';
    WhatsAppAssistant::assertPrompted(function ($prompt) use (&$model) {
        $model = $prompt->model;

        return true;
    });

    return $model;
}

it('answers with the reply model chosen in the settings, Claude included', function () {
    config(['ai.registry' => [
        ['id' => 'claude', 'name' => 'Claude Sonnet 5.5', 'provider' => 'anthropic', 'model_key' => 'claude-sonnet-5-5', 'capabilities' => ['text', 'chat'], 'is_active' => true],
    ]]);

    $reply = app(AssistantRunner::class)->reply(AssistantRunner::MODE_CUSTOMER, 'سؤال', [], ['auto_reply_ai_model_id' => 'claude']);

    expect(promptedModel())->toBe('claude-sonnet-5-5')
        ->and($reply->toArray())->toMatchArray(['provider' => 'anthropic', 'model' => 'claude-sonnet-5-5']);
});

it('falls back to the general chat model when the chosen reply model is disabled', function () {
    config(['ai.registry' => [
        ['id' => 'claude', 'name' => 'Claude', 'provider' => 'anthropic', 'model_key' => 'claude-sonnet-5-5', 'capabilities' => ['chat'], 'is_active' => false],
    ], 'ai.models.chat' => 'gpt-4o-mini']);

    app(AssistantRunner::class)->reply(AssistantRunner::MODE_CUSTOMER, 'سؤال', [], ['auto_reply_ai_model_id' => 'claude']);

    expect(promptedModel())->toBe(App\Ai\Support\AiConfiguration::textModel('chat'))
        ->and(promptedModel())->not->toBe('claude-sonnet-5-5');
});

/** Anthropic options the agent would send in the last prompt. */
function promptedAnthropicOptions(): array
{
    // assertNotPrompted visits every recorded prompt; keep the last one's options.
    $options = [];
    WhatsAppAssistant::assertNotPrompted(function ($prompt) use (&$options) {
        $options = $prompt->agent->providerOptions('anthropic');

        return false;
    });

    return $options;
}

it('asks recent Claude models for deeper reasoning on technical questions only', function () {
    config(['ai.registry' => [
        ['id' => 'claude', 'name' => 'Claude', 'provider' => 'anthropic', 'model_key' => 'claude-opus-5-5', 'capabilities' => ['chat'], 'is_active' => true],
        ['id' => 'old', 'name' => 'Old Claude', 'provider' => 'anthropic', 'model_key' => 'claude-sonnet-4-20250514', 'capabilities' => ['chat'], 'is_active' => true],
    ]]);
    $run = function (string $mode, string $model, string $effort = 'high') {
        app(AssistantRunner::class)->reply($mode, 'سؤال', [], ['auto_reply_ai_model_id' => $model, 'auto_reply_tech_effort' => $effort]);
    };

    $run(AssistantRunner::MODE_TECHNICAL, 'claude');
    expect(promptedAnthropicOptions())->toBe(['output_config' => ['effort' => 'high']]);

    $run(AssistantRunner::MODE_CUSTOMER, 'claude');
    expect(promptedAnthropicOptions())->toBe([]);

    $run(AssistantRunner::MODE_TECHNICAL, 'claude', 'default');
    expect(promptedAnthropicOptions())->toBe([]);

    // Older Claude models reject `effort`.
    $run(AssistantRunner::MODE_TECHNICAL, 'old');
    expect(promptedAnthropicOptions())->toBe([]);
});

it('tells the technical assistant to give full solutions in WhatsApp code blocks', function () {
    $prompt = app(App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder::class)
        ->buildAgentInstructions('technical', [], 'سؤال', false);

    expect($prompt)->toContain('الحل الكامل')->toContain('```')->not->toContain('6 أسطر');
});

it('builds a bounded retrieval query from the previous question', function () {
    $builder = App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder::class;

    expect($builder::retrievalQuery('وفي 11؟', null))->toBe('وفي 11؟')
        ->and($builder::retrievalQuery('وفي 11؟', 'migration في Laravel'))->toBe("migration في Laravel\nوفي 11؟")
        ->and(mb_strlen($builder::retrievalQuery('س', str_repeat('ا', 2000))))->toBeLessThanOrEqual(500);
});

it('lets the model answer general questions itself, unless the admin turns that off', function () {
    $build = fn (bool $general) => app(App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder::class)
        ->buildAgentInstructions('customer', ['auto_reply_general_knowledge_enabled' => $general], 'ما عاصمة تركيا؟', false);

    expect($build(true))->toContain('فأجب عنه مباشرة وبثقة من معرفتك العامة')
        ->toContain('فلا تخترعه ولا تخمّنه')
        ->not->toContain('أو لم تجد جواباً موثوقاً بعد البحث')
        ->and($build(false))->toContain('أجب فقط ضمن النطاقات')
        ->toContain('أو لم تجد جواباً موثوقاً بعد البحث')
        ->not->toContain('من معرفتك العامة. لا تعتذر');
});

it('answers general questions by default and saves the choice', function () {
    $service = app(App\Services\WhatsApp\WhatsAppSettingsService::class);
    expect($service->getAutoReplySettings()['auto_reply_general_knowledge_enabled'])->toBeTrue();

    $service->updateSettings(['auto_reply_general_knowledge_enabled' => 'false']);
    expect($service->getAutoReplySettings()['auto_reply_general_knowledge_enabled'])->toBeFalse();
});

it('checks the allowed sites before answering a programming question from memory', function () {
    $build = fn (bool $web) => app(App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder::class)
        ->buildAgentInstructions('customer', ['auto_reply_general_knowledge_enabled' => true], 'كيف أستخدم match في PHP؟', $web);

    expect($build(true))->toContain('فابحث في الويب قبل أن تجيب')
        ->and($build(false))->not->toContain('فابحث في الويب قبل أن تجيب')->toContain('لا يمكنك تأكيد أحدث معلومة عنه');
});

it('does not follow a public page to an internal address', function () {
    Illuminate\Support\Facades\Http::fake([
        '1.1.1.1/*' => Illuminate\Support\Facades\Http::response('', 302, ['Location' => 'http://127.0.0.1/secret']),
        '1.0.0.1/*' => Illuminate\Support\Facades\Http::response('', 302, ['Location' => 'http://8.8.8.8/page']),
        '8.8.8.8/*' => Illuminate\Support\Facades\Http::response('public text', 200, ['Content-Type' => 'text/plain']),
        '127.0.0.1/*' => Illuminate\Support\Facades\Http::response('internal secret', 200, ['Content-Type' => 'text/plain']),
    ]);
    $read = fn (string $url) => (string) (new App\Ai\Tools\FetchPage(app(App\Services\BotKnowledge\KnowledgeSourceSyncService::class), [], new ToolActivity))
        ->handle(new Request(['url' => $url]));

    expect($read('http://1.1.1.1/a'))->toBe('تعذّر قراءة الصفحة.')
        ->and($read('http://1.0.0.1/a'))->toContain('public text');
});
