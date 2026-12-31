<?php

namespace App\Ai\Tools;

use App\Services\BotKnowledge\KnowledgeSourceSyncService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

/** Reads a web page found by search_web (fallback for providers without built-in web tools). */
class FetchPage implements Tool
{
    /** @param  string[]  $domains */
    public function __construct(
        private KnowledgeSourceSyncService $fetcher,
        private array $domains,
        private ToolActivity $activity,
    ) {}

    public function name(): string
    {
        return 'fetch_page';
    }

    public function description(): Stringable|string
    {
        return 'Read the text of a web page (e.g. a result from search_web) to answer precisely.';
    }

    public function handle(Request $request): Stringable|string
    {
        $url = trim((string) ($request['url'] ?? ''));
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return 'رابط غير صالح.';
        }

        // Checked again on every redirect: a public page must not lead to an internal address.
        $allowed = fn (string $target) => DomainAllowList::allows($this->domains, $target) && ! DomainAllowList::isPrivateHost($target);
        if (! $allowed($url)) {
            return 'هذا الموقع غير مسموح به.';
        }

        try {
            $page = $this->fetcher->fetchPage($url, $allowed);
        } catch (Throwable) {
            return 'تعذّر قراءة الصفحة.';
        }

        $this->activity->record($this->name(), $url, [$url]);

        return ($page['title'] ?? $url)."\n".$url."\n\n".mb_substr((string) ($page['text'] ?? ''), 0, 6000);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->description('Absolute http(s) URL of the page.')->required(),
        ];
    }
}
