<?php

namespace App\Jobs;

use App\Ai\Support\AiConfiguration;
use App\Models\BotApprovedAnswer;
use App\Models\BotKnowledgeChunk;
use App\Models\BotKnowledgeSource;
use App\Services\BotKnowledge\ApprovedAnswerRetriever;
use App\Services\BotKnowledge\EmbeddingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Indexes knowledge that has no usable embedding: added before an AI key existed, during a provider
 * outage, or with another embeddings model. Runs hourly and after the AI settings change.
 */
class EmbedKnowledgeChunksJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public int $uniqueFor = 900;

    /** Stop well before the timeout; the next run continues. */
    private const MAX_SECONDS = 480;

    public function __construct()
    {
        $this->onQueue('default');
    }

    public function handle(EmbeddingService $embeddings, ApprovedAnswerRetriever $approved): void
    {
        $model = AiConfiguration::embeddingsModel();
        $outdated = fn ($q) => $q->whereNull('embedding')->orWhereNull('embedding_model')->orWhere('embedding_model', '!=', $model);
        $stopAt = now()->addSeconds(self::MAX_SECONDS);

        foreach (BotApprovedAnswer::query()->where($outdated)->lazyById(100) as $answer) {
            // Keep the old vector when the service is down: ask first, then save.
            if ($embeddings->embed($answer->question) === null || ! $approved->index($answer)) {
                return;
            }
        }

        foreach (BotKnowledgeChunk::query()->where($outdated)->lazyById(100) as $chunk) {
            $vector = $embeddings->embed((string) $chunk->content);
            // No key or the provider is down: nothing else would work either.
            if ($vector === null) {
                return;
            }
            $chunk->update(['embedding' => $vector, 'embedding_model' => $model]);

            if (now()->greaterThan($stopAt)) {
                return;
            }
        }

        BotKnowledgeSource::query()->where('last_error', BotKnowledgeSource::NOTE_NOT_EMBEDDED)->update(['last_error' => null]);
    }
}
