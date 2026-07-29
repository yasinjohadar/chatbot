<?php

namespace App\Services\BotKnowledge;

use App\Models\BotKnowledgeChunk;
use App\Models\BotKnowledgeSource;
use Illuminate\Support\Collection;

class KnowledgeRetriever
{
    public function __construct(
        private EmbeddingService $embeddings,
    ) {}

    /**
     * Retrieve top-K relevant chunks for a user question.
     *
     * @return Collection<int, BotKnowledgeChunk>
     */
    public function retrieve(string $question, int $limit = 6, float $minScore = 0.25): Collection
    {
        $question = trim($question);
        if ($question === '') {
            return collect();
        }

        $queryEmbedding = $this->embeddings->embed($question);
        if ($queryEmbedding === null) {
            // Fallback: keyword contains search when embeddings unavailable
            return $this->keywordFallback($question, $limit);
        }

        $chunks = BotKnowledgeChunk::query()
            ->withEmbedding()
            ->whereHas('source', fn ($q) => $q->active()->where('sync_status', BotKnowledgeSource::STATUS_READY))
            ->with(['page:id,title,url', 'source:id,name'])
            ->latest('id')
            ->limit(400)
            ->get();

        if ($chunks->isEmpty()) {
            return collect();
        }

        $scored = $chunks->map(function (BotKnowledgeChunk $chunk) use ($queryEmbedding) {
            $score = $this->embeddings->cosineSimilarity($queryEmbedding, $chunk->embedding ?? []);

            return ['chunk' => $chunk, 'score' => $score];
        })
            ->filter(fn ($row) => $row['score'] >= $minScore)
            ->sortByDesc('score')
            ->take($limit)
            ->values();

        return $scored->pluck('chunk');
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

    protected function keywordFallback(string $question, int $limit): Collection
    {
        $terms = collect(preg_split('/\s+/u', mb_strtolower($question)) ?: [])
            ->filter(fn ($t) => mb_strlen($t) >= 3)
            ->take(5)
            ->values();

        if ($terms->isEmpty()) {
            return collect();
        }

        $query = BotKnowledgeChunk::query()
            ->whereHas('source', fn ($q) => $q->active())
            ->with(['page:id,title,url', 'source:id,name']);

        $query->where(function ($q) use ($terms) {
            foreach ($terms as $term) {
                $q->orWhere('content', 'like', '%'.$term.'%');
            }
        });

        return $query->latest('id')->limit($limit)->get();
    }
}
