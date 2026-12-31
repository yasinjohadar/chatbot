<?php

namespace App\Services\BotKnowledge;

use App\Models\BotKnowledgeChunk;
use App\Models\BotKnowledgeSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KnowledgeRetriever
{
    /** Chunks scored per DB round-trip (embeddings are JSON; MySQL 5.7 has no vector index). */
    private const BATCH = 500;

    public function __construct(
        private EmbeddingService $embeddings,
    ) {}

    /**
     * Retrieve top-K relevant chunks for a user question.
     *
     * @param  string|null  $audience  customer | technical — also includes sources marked "both"; null = all.
     * @return Collection<int, BotKnowledgeChunk>
     */
    public function retrieve(string $question, int $limit = 6, float $minScore = 0.25, ?string $audience = null): Collection
    {
        $question = trim($question);
        if ($question === '') {
            return collect();
        }

        $queryEmbedding = $this->embeddings->embed($question);
        if ($queryEmbedding === null) {
            return $this->keywordFallback($question, $limit, $audience);
        }

        $dimensions = count($queryEmbedding);
        $best = [];

        // Score every eligible chunk in batches, keeping only the current top-K in memory.
        $this->eligibleChunks($audience)
            ->withEmbedding()
            ->select(['id', 'bot_knowledge_source_id', 'bot_knowledge_page_id', 'embedding'])
            ->chunkById(self::BATCH, function ($chunks) use ($queryEmbedding, $dimensions, $minScore, $limit, &$best) {
                foreach ($chunks as $chunk) {
                    $vector = $chunk->embedding ?? [];
                    // Vectors from a different embedding model are not comparable.
                    if (count($vector) !== $dimensions) {
                        continue;
                    }

                    $score = $this->embeddings->cosineSimilarity($queryEmbedding, $vector);
                    if ($score < $minScore) {
                        continue;
                    }

                    $best[$chunk->id] = $score;
                }

                arsort($best);
                $best = array_slice($best, 0, $limit, true);
            });

        $found = collect();
        if ($best !== []) {
            $chunks = BotKnowledgeChunk::query()
                ->with(['page:id,title,url', 'source:id,name'])
                ->whereIn('id', array_keys($best))
                ->get()
                ->keyBy('id');
            $found = collect(array_keys($best))->map(fn ($id) => $chunks->get($id))->filter()->values();
        }

        // Content saved but not embedded yet is still findable by its words.
        return $found->count() < $limit
            ? $found->concat($this->keywordFallback($question, $limit - $found->count(), $audience, onlyNotEmbedded: true))
            : $found;
    }

    /**
     * Format retrieved chunks for prompt injection.
     */
    public function formatForPrompt(Collection $chunks, int $maxChars = 5000): string
    {
        if ($chunks->isEmpty()) {
            return '';
        }

        $lines = ['=== مقاطع مسترجعة من مصادر المعرفة (RAG) ==='];
        $remaining = $maxChars;

        foreach ($chunks as $chunk) {
            if ($remaining <= 0) {
                break;
            }

            $title = $chunk->page?->title ?: ($chunk->source?->name ?? 'مصدر');
            $url = $chunk->page?->url;
            $header = '--- '.$title.($url ? ' | '.$url : '').' ---';
            $body = trim((string) $chunk->content);
            $block = $header."\n".$body;
            $block = mb_substr($block, 0, min($remaining, 1200));
            $remaining -= mb_strlen($block);
            $lines[] = $block;
        }

        return implode("\n\n", $lines);
    }

    /** Chunks from active sources visible to the given audience (a source being refreshed keeps its last content). */
    protected function eligibleChunks(?string $audience): Builder
    {
        return BotKnowledgeChunk::query()->whereHas('source', function ($q) use ($audience) {
            $q->active();
            if ($audience !== null) {
                $q->whereIn('audience', [$audience, BotKnowledgeSource::AUDIENCE_BOTH]);
            }
        });
    }

    protected function keywordFallback(string $question, int $limit, ?string $audience, bool $onlyNotEmbedded = false): Collection
    {
        $terms = collect(preg_split('/[\s\p{P}]+/u', mb_strtolower($question)) ?: [])
            ->filter(fn ($t) => mb_strlen($t) >= 3)
            ->unique()
            ->take(8)
            ->values();

        if ($terms->isEmpty()) {
            return collect();
        }

        return $this->eligibleChunks($audience)
            ->when($onlyNotEmbedded, fn ($q) => $q->whereNull('embedding'))
            ->with(['page:id,title,url', 'source:id,name'])
            ->where(function ($q) use ($terms) {
                foreach ($terms as $term) {
                    $q->orWhere('content', 'like', '%'.addcslashes($term, '%_\\').'%');
                }
            })
            ->latest('id')
            ->limit(200)
            ->get()
            // Most matching words first.
            ->sortByDesc(fn (BotKnowledgeChunk $c) => $terms->filter(fn ($t) => mb_stripos((string) $c->content, $t) !== false)->count())
            ->take($limit)
            ->values();
    }
}
