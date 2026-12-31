<?php

namespace App\Services\BotKnowledge;

use App\Ai\Support\AiConfiguration;
use App\Models\BotKnowledgeChunk;
use App\Models\BotKnowledgePage;
use App\Models\BotKnowledgeSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class KnowledgeSourceSyncService
{
    public function __construct(
        private HtmlTextExtractor $extractor,
        private KnowledgeChunker $chunker,
        private EmbeddingService $embeddings,
        private BotKnowledgeDocumentProcessor $documentProcessor,
        private DocumentTextExtractor $textExtractor,
    ) {}

    public function sync(BotKnowledgeSource $source): void
    {
        $source->update([
            'sync_status' => BotKnowledgeSource::STATUS_SYNCING,
            'last_error' => null,
        ]);

        try {
            match ($source->type) {
                BotKnowledgeSource::TYPE_URL => $this->syncUrl($source),
                BotKnowledgeSource::TYPE_SITE => $this->syncSite($source),
                BotKnowledgeSource::TYPE_UPLOAD => $this->syncUpload($source),
                default => throw new \InvalidArgumentException('Unknown source type: '.$source->type),
            };

            $source->refresh();
            $pages = $source->pages()->count();
            $chunks = $source->chunks()->count();

            $source->update([
                'sync_status' => BotKnowledgeSource::STATUS_READY,
                'pages_count' => $pages,
                'chunks_count' => $chunks,
                'last_synced_at' => now(),
                'next_sync_at' => now()->addHours(max(1, (int) $source->refresh_hours)),
                'last_error' => $source->chunks()->whereNull('embedding')->exists() ? BotKnowledgeSource::NOTE_NOT_EMBEDDED : null,
            ]);
        } catch (Throwable $e) {
            Log::error('Knowledge source sync failed', [
                'source_id' => $source->id,
                'error' => $e->getMessage(),
            ]);

            $source->update([
                'sync_status' => BotKnowledgeSource::STATUS_FAILED,
                'last_error' => $e->getMessage(),
                'next_sync_at' => now()->addHours(6),
            ]);

            throw $e;
        }
    }

    protected function syncUrl(BotKnowledgeSource $source): void
    {
        $url = trim((string) $source->source_uri);
        if ($url === '') {
            throw new \RuntimeException('رابط المصدر فارغ.');
        }

        $this->replaceSourceContent($source, [$this->fetchPage($url)]);
    }

    protected function syncSite(BotKnowledgeSource $source): void
    {
        $root = trim((string) $source->source_uri);
        if ($root === '') {
            throw new \RuntimeException('رابط الموقع فارغ.');
        }

        $root = $this->extractor->normalizeUrl($root);
        $maxPages = max(1, min(200, (int) $source->max_pages));
        $queue = [$root];
        $seen = [];
        $pages = [];

        while ($queue !== [] && count($pages) < $maxPages) {
            $url = array_shift($queue);
            $normalized = $this->extractor->normalizeUrl($url);
            if (isset($seen[$normalized])) {
                continue;
            }
            $seen[$normalized] = true;

            if (! $this->extractor->sameHost($normalized, $root)) {
                continue;
            }

            // Skip non-document-looking paths
            if (preg_match('/\.(jpg|jpeg|png|gif|svg|css|js|zip|pdf|mp4|woff2?)(\?|$)/i', $normalized)) {
                continue;
            }

            try {
                $page = $this->fetchPage($normalized);
                $pages[] = $page;

                foreach ($page['links'] as $link) {
                    $link = $this->extractor->normalizeUrl($link);
                    if (! isset($seen[$link]) && $this->extractor->sameHost($link, $root)) {
                        $queue[] = $link;
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Site crawl page failed', ['url' => $normalized, 'error' => $e->getMessage()]);
            }

            usleep(200000); // 200ms politeness delay
        }

        if ($pages === []) {
            throw new \RuntimeException('لم يتم استخراج أي صفحات من الموقع.');
        }

        $this->replaceSourceContent($source, $pages);
    }

    protected function syncUpload(BotKnowledgeSource $source): void
    {
        $meta = $source->meta ?? [];
        $documentId = $meta['document_id'] ?? null;
        $filePath = $meta['file_path'] ?? $source->source_uri;

        $text = '';
        $title = $source->name;

        if ($documentId) {
            $document = \App\Models\BotKnowledgeDocument::find($documentId);
            if ($document) {
                if ($document->status !== \App\Models\BotKnowledgeDocument::STATUS_PROCESSED || empty($document->extracted_text)) {
                    $this->documentProcessor->process($document);
                    $document->refresh();
                }
                if ($document->status === \App\Models\BotKnowledgeDocument::STATUS_FAILED) {
                    throw new \RuntimeException((string) $document->error);
                }
                $text = (string) $document->extracted_text;
                $title = $document->title ?: $title;
            }
        } elseif ($filePath && Storage::disk('local')->exists($filePath)) {
            $text = $this->textExtractor->extract((string) Storage::disk('local')->get($filePath), pathinfo($filePath, PATHINFO_EXTENSION));
        }

        if (trim($text) === '') {
            throw new \RuntimeException('لا يوجد نص مستخرج من الملف المرفوع.');
        }

        $this->replaceSourceContent($source, [[
            'url' => null,
            'title' => $title,
            'text' => $text,
            'links' => [],
        ]]);
    }

    /**
     * Also used by the WhatsApp assistant's fetch_page tool.
     *
     * @param  (callable(string): bool)|null  $allowed  checks every redirect target; null = follow all
     * @return array{url: string, title: ?string, text: string, links: string[]}
     */
    public function fetchPage(string $url, ?callable $allowed = null): array
    {
        $response = Http::timeout(30)
            ->when($allowed !== null, fn ($http) => $http->withOptions(['allow_redirects' => [
                'max' => 5,
                'on_redirect' => function ($request, $response, $uri) use ($allowed) {
                    if (! $allowed((string) $uri)) {
                        throw new \RuntimeException('Redirect to a forbidden address.');
                    }
                },
            ]]))
            ->withHeaders([
                'User-Agent' => 'ChatBotKnowledgeBot/1.0 (+local knowledge sync)',
                'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.8',
            ])
            ->get($url);

        if (! $response->successful()) {
            throw new \RuntimeException('فشل جلب الصفحة (HTTP '.$response->status().'): '.$url);
        }

        $body = (string) $response->body();
        $contentType = strtolower((string) $response->header('Content-Type'));

        if (str_contains($contentType, 'text/plain') || str_contains($contentType, 'markdown')) {
            return [
                'url' => $url,
                'title' => basename(parse_url($url, PHP_URL_PATH) ?: $url),
                'text' => trim($body),
                'links' => [],
            ];
        }

        $extracted = $this->extractor->extract($body, $url);
        if (trim($extracted['text']) === '') {
            throw new \RuntimeException('الصفحة لا تحتوي نصاً قابلاً للاستخراج: '.$url);
        }

        return [
            'url' => $url,
            'title' => $extracted['title'],
            'text' => $extracted['text'],
            'links' => $extracted['links'],
        ];
    }

    /**
     * @param  array<int, array{url: ?string, title: ?string, text: string, links?: string[]}>  $pagesData
     */
    protected function replaceSourceContent(BotKnowledgeSource $source, array $pagesData): void
    {
        // Prepare everything first (embedding is slow), then swap at once: the bot keeps
        // answering from the old content during a refresh, and keeps it if the refresh fails.
        $model = AiConfiguration::embeddingsModel();
        $embeddingsDown = false;
        $pages = [];

        foreach ($pagesData as $data) {
            $text = trim((string) ($data['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $chunks = [];
            foreach ($this->chunker->chunk($text) as $index => $chunkText) {
                // After one failure do not wait for every other chunk to fail too: EmbedKnowledgeChunksJob completes them.
                $embedding = $embeddingsDown ? null : $this->embeddings->embed($chunkText);
                $embeddingsDown = $embedding === null;

                $chunks[] = [
                    'chunk_index' => $index,
                    'content' => $chunkText,
                    'embedding' => $embedding,
                    'embedding_model' => $embedding !== null ? $model : null,
                    'token_estimate' => (int) ceil(mb_strlen($chunkText) / 4),
                ];
            }

            $pages[] = [[
                'url' => $data['url'] ?? null,
                'title' => $data['title'] ?? null,
                'content' => $text,
                'content_hash' => hash('sha256', $text),
                'status' => BotKnowledgePage::STATUS_READY,
            ], $chunks];
        }

        DB::transaction(function () use ($source, $pages) {
            $source->chunks()->delete();
            $source->pages()->delete();

            foreach ($pages as [$attributes, $chunks]) {
                $page = BotKnowledgePage::create(['bot_knowledge_source_id' => $source->id, ...$attributes]);
                foreach ($chunks as $chunk) {
                    BotKnowledgeChunk::create(['bot_knowledge_source_id' => $source->id, 'bot_knowledge_page_id' => $page->id, ...$chunk]);
                }
            }
        });
    }
}
