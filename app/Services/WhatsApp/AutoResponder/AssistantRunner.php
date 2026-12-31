<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Ai\Agents\WhatsAppAssistant;
use App\Ai\Support\AiConfiguration;
use App\Ai\Tools\FetchPage;
use App\Ai\Tools\GetMarketingFacts;
use App\Ai\Tools\RequestHumanHandoff;
use App\Ai\Tools\SaveLead;
use App\Ai\Tools\SearchKnowledgeBase;
use App\Ai\Tools\SearchWeb;
use App\Ai\Tools\ToolActivity;
use App\Models\BotKnowledgeSource;
use App\Models\WhatsAppChat;
use App\Services\BotKnowledge\KnowledgeRetriever;
use App\Services\BotKnowledge\KnowledgeSourceSyncService;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Providers\Tools\WebSearch;
use Throwable;

/**
 * Runs one assistant reply: picks the mode's tools (knowledge base, marketing facts, handoff, web search
 * with the provider's built-in tool or the Tavily/Brave fallback), the model, and the conversation history.
 */
class AssistantRunner
{
    public const MODE_CUSTOMER = 'customer';

    public const MODE_TECHNICAL = 'technical';

    /** Providers whose APIs offer a built-in, domain-restrictable web search (laravel/ai WebSearch). */
    private const NATIVE_WEB_SEARCH = ['openai', 'anthropic', 'gemini'];

    public function __construct(
        private WhatsAppAutoReplyPromptBuilder $prompts,
        private KnowledgeRetriever $retriever,
        private KnowledgeSourceSyncService $fetcher,
    ) {}

    /**
     * @param  Message[]  $history
     * @param  array  $attachments  laravel/ai files (e.g. images the user sent)
     * @param  string|null  $previousQuestion  the asker's previous message (helps retrieval for follow-up questions)
     */
    public function reply(string $mode, string $question, array $history, array $settings, ?WhatsAppChat $chat = null, array $attachments = [], ?string $previousQuestion = null): AssistantReply
    {
        $activity = new ToolActivity;
        [$provider, $model] = $this->providerAndModel($settings);
        [$webTools, $webMode] = $this->webTools($mode, $settings, $provider, $activity);

        $tools = [
            new SearchKnowledgeBase($this->retriever, $mode === self::MODE_TECHNICAL ? BotKnowledgeSource::AUDIENCE_TECHNICAL : BotKnowledgeSource::AUDIENCE_CUSTOMER, $activity),
            ...$webTools,
        ];
        $awaitingHuman = (bool) $chat?->isAwaitingHuman();
        if ($mode === self::MODE_CUSTOMER) {
            $tools[] = new GetMarketingFacts($activity);
        }
        if ($mode === self::MODE_CUSTOMER && ! $awaitingHuman) {
            $tools[] = new RequestHumanHandoff($chat, (int) ($settings['auto_reply_handoff_max_hours'] ?? 24), $activity, (bool) ($settings['auto_reply_general_knowledge_enabled'] ?? true));
        }
        if ($mode === self::MODE_CUSTOMER) {
            $tools[] = new SaveLead($chat, $activity);
        }

        $instructions = $this->prompts->buildAgentInstructions($mode, $settings, $question, $webTools !== [], $previousQuestion, $activity, $awaitingHuman);
        $agent = new WhatsAppAssistant($instructions, $tools, $history, $this->providerOptions($mode, $settings, $model));

        $startedAt = hrtime(true);
        $elapsedMs = fn () => (int) ((hrtime(true) - $startedAt) / 1_000_000);

        try {
            $response = $agent->prompt($question, $attachments, provider: $provider, model: $model, timeout: min(60, AiConfiguration::timeout()));
            $text = trim((string) $response->text);
        } catch (Throwable $e) {
            Log::channel('whatsapp')->error('AutoResponder: assistant failed', [
                'mode' => $mode,
                'provider' => $this->providerName($provider),
                'model' => $model,
                'error' => $e->getMessage(),
            ]);

            return new AssistantReply(null, $activity, $webMode, $e->getMessage(), $this->providerName($provider), $model, null, $elapsedMs());
        }

        return new AssistantReply($text !== '' ? $text : null, $activity, $webMode, null, $this->providerName($provider), $model, $response->usage, $elapsedMs());
    }

    /**
     * Deeper reasoning for technical questions on Claude models that accept `effort`
     * (older Claude models reject the field, so they get nothing).
     *
     * @return array<string, array<string, mixed>>
     */
    private function providerOptions(string $mode, array $settings, string $model): array
    {
        $effort = (string) ($settings['auto_reply_tech_effort'] ?? 'high');
        if ($mode !== self::MODE_TECHNICAL || ! in_array($effort, ['low', 'medium', 'high'], true) || ! self::supportsEffort($model)) {
            return [];
        }

        return ['anthropic' => ['output_config' => ['effort' => $effort]]];
    }

    public static function supportsEffort(string $model): bool
    {
        return (bool) preg_match('/^claude-(opus-(4-[5-9]|[5-9])|sonnet-(4-[6-9]|[5-9])|haiku-[5-9]|fable-|mythos-)/', $model);
    }

    private function providerName(Lab|string $provider): string
    {
        return $provider instanceof Lab ? $provider->value : (string) $provider;
    }

    /** @return array{0: Lab|string, 1: string} */
    private function providerAndModel(array $settings): array
    {
        $entry = ReplyModelResolver::find((array) config('ai.registry', []), (string) ($settings['auto_reply_ai_model_id'] ?? ''));
        if ($entry !== null) {
            return [Lab::tryFrom($entry['provider']) ?? $entry['provider'], (string) $entry['model_key']];
        }

        return [AiConfiguration::textProvider(), AiConfiguration::textModel('chat')];
    }

    /**
     * @return array{0: array, 1: string} tools + description of the web mode (none | native | tavily | brave)
     */
    private function webTools(string $mode, array $settings, Lab|string $provider, ToolActivity $activity): array
    {
        if (! ($settings['auto_reply_web_search_enabled'] ?? false)) {
            return [[], 'none'];
        }

        $domains = $mode === self::MODE_TECHNICAL
            ? ($settings['auto_reply_tech_web_domains'] ?? [])
            : ($settings['auto_reply_customer_web_domains'] ?? []);

        // No list: the whole web, or none when customers may only be answered from our own information.
        if ($mode === self::MODE_CUSTOMER && $domains === [] && ! ($settings['auto_reply_general_knowledge_enabled'] ?? true)) {
            return [[], 'none'];
        }

        $providerName = $provider instanceof Lab ? $provider->value : (string) $provider;
        if (in_array($providerName, self::NATIVE_WEB_SEARCH, true)) {
            return [[new WebSearch(maxSearches: 3, allowedDomains: $domains)], 'native'];
        }

        $fallback = $settings['auto_reply_search_provider'] ?? 'none';
        $key = (string) ($settings['auto_reply_search_api_key'] ?? '');
        if ($fallback !== 'none' && $key !== '') {
            return [[
                new SearchWeb($fallback, $key, $domains, $activity),
                new FetchPage($this->fetcher, $domains, $activity),
            ], $fallback];
        }

        return [[], 'none'];
    }
}
