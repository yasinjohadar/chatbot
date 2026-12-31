<?php

namespace App\Ai\Tools;

use App\Services\BotKnowledge\KnowledgeRetriever;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/** Searches our own knowledge sources (RAG), limited to the assistant's audience. */
class SearchKnowledgeBase implements Tool
{
    public function __construct(
        private KnowledgeRetriever $retriever,
        private string $audience,
        private ToolActivity $activity,
    ) {}

    public function name(): string
    {
        return 'search_knowledge_base';
    }

    public function description(): Stringable|string
    {
        return 'Search the organisation\'s internal knowledge base (documents, official pages). Use it before answering factual questions.';
    }

    public function handle(Request $request): Stringable|string
    {
        $query = trim((string) ($request['query'] ?? ''));
        $chunks = $this->retriever->retrieve($query, 5, 0.25, $this->audience);
        $this->activity->record($this->name(), $query, $chunks->map(fn ($c) => $c->page?->url)->filter()->values()->all());
        $this->activity->knowledgeHits += $chunks->count();

        return $chunks->isEmpty()
            ? 'لا توجد نتائج في المعرفة الداخلية لهذا السؤال.'
            : $this->retriever->formatForPrompt($chunks, 4000);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('The search query, in the user\'s language.')->required(),
        ];
    }
}
