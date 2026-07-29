<?php

namespace App\Services\BotKnowledge;

use App\Ai\Support\AiConfiguration;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Embeddings;
use Throwable;

class EmbeddingService
{
    /**
     * @return float[]|null
     */
    public function embed(string $text): ?array
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        // Keep payload reasonable for embedding APIs
        $text = mb_substr($text, 0, 6000);

        try {
            $response = Embeddings::for([$text])
                ->timeout(min(60, AiConfiguration::timeout()))
                ->generate(
                    provider: AiConfiguration::embeddingsProvider(),
                    model: AiConfiguration::embeddingsModel(),
                );

            $vector = $response->embeddings[0] ?? null;

            return is_array($vector) ? array_map('floatval', $vector) : null;
        } catch (Throwable $e) {
            Log::warning('Embedding generation failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @param  float[]  $a
     * @param  float[]  $b
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
