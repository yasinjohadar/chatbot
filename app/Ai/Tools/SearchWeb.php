<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

/**
 * Fallback web search (Tavily / Brave) for AI providers without a built-in web search tool.
 * Restricted to the allowed domains when a list is configured.
 */
class SearchWeb implements Tool
{
    /** @param  string[]  $domains */
    public function __construct(
        private string $provider,
        private string $apiKey,
        private array $domains,
        private ToolActivity $activity,
    ) {}

    public function name(): string
    {
        return 'search_web';
    }

    public function description(): Stringable|string
    {
        $scope = $this->domains === [] ? 'the web' : 'these sites only: '.implode(', ', $this->domains);

        return "Search {$scope} for up-to-date documentation and references. Returns titles, URLs and snippets.";
    }

    public function handle(Request $request): Stringable|string
    {
        $query = trim((string) ($request['query'] ?? ''));
        if ($query === '') {
            return 'لم يُحدَّد سؤال للبحث.';
        }

        try {
            $results = $this->provider === 'brave' ? $this->brave($query) : $this->tavily($query);
        } catch (Throwable $e) {
            return 'تعذّر البحث في الويب حالياً.';
        }

        $results = array_values(array_filter($results, fn ($r) => DomainAllowList::allows($this->domains, $r['url'])));
        $this->activity->record($this->name(), $query, array_column($results, 'url'));

        if ($results === []) {
            return 'لا توجد نتائج من المصادر المسموح بها.';
        }

        return collect($results)->take(5)
            ->map(fn ($r) => "- {$r['title']}\n  {$r['url']}\n  ".mb_substr($r['snippet'], 0, 500))
            ->implode("\n");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('The search query (English often works best for technical docs).')->required(),
        ];
    }

    /** @return array<int, array{title: string, url: string, snippet: string}> */
    private function tavily(string $query): array
    {
        $response = Http::timeout(20)->withToken($this->apiKey)->post('https://api.tavily.com/search', array_filter([
            'query' => $query,
            'max_results' => 5,
            'include_domains' => $this->domains ?: null,
        ]))->throw()->json();

        return array_map(fn ($r) => [
            'title' => (string) ($r['title'] ?? ''),
            'url' => (string) ($r['url'] ?? ''),
            'snippet' => (string) ($r['content'] ?? ''),
        ], $response['results'] ?? []);
    }

    /** @return array<int, array{title: string, url: string, snippet: string}> */
    private function brave(string $query): array
    {
        if ($this->domains !== []) {
            $query .= ' ('.implode(' OR ', array_map(fn ($d) => 'site:'.$d, $this->domains)).')';
        }

        $response = Http::timeout(20)
            ->withHeaders(['X-Subscription-Token' => $this->apiKey, 'Accept' => 'application/json'])
            ->get('https://api.search.brave.com/res/v1/web/search', ['q' => $query, 'count' => 5])
            ->throw()->json();

        return array_map(fn ($r) => [
            'title' => (string) ($r['title'] ?? ''),
            'url' => (string) ($r['url'] ?? ''),
            'snippet' => strip_tags((string) ($r['description'] ?? '')),
        ], $response['web']['results'] ?? []);
    }
}
