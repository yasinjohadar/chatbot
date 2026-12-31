<?php

namespace App\Services\Ai;

use Laravel\Ai\Responses\Data\Usage;

/**
 * Approximate USD cost of one model call from the prices kept on the AI model registry
 * (USD per 1M tokens). Returns null when the model has no input/output price.
 */
class ModelPricing
{
    public function __construct(private AiPanelConfigService $panel) {}

    public function cost(string $provider, string $model, ?Usage $usage): ?float
    {
        if ($usage === null) {
            return null;
        }

        $entry = $this->panel->findRegistryByProviderAndKey($provider, $model);
        $input = $entry['price_input'] ?? null;
        $output = $entry['price_output'] ?? null;
        if ($input === null || $output === null) {
            return null;
        }

        // Missing cache prices fall back to the input price (an upper bound).
        $cacheRead = $entry['price_cache_read'] ?? $input;
        $cacheWrite = $entry['price_cache_write'] ?? $input;

        // Reasoning tokens are already part of the output tokens on Anthropic and OpenAI.
        $total = $usage->promptTokens * $input
            + $usage->completionTokens * $output
            + $usage->cacheReadInputTokens * $cacheRead
            + $usage->cacheWriteInputTokens * $cacheWrite;

        return round($total / 1_000_000, 6);
    }
}
