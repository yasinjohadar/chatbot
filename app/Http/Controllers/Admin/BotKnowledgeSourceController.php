<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncKnowledgeSourceJob;
use App\Models\BotDomain;
use App\Models\BotKnowledgeDocument;
use App\Models\BotKnowledgeSource;
use App\Services\BotKnowledge\KnowledgeRetriever;
use App\Services\BotKnowledge\KnowledgeSourceSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BotKnowledgeSourceController extends Controller
{
    public function index(): Response
    {
        $sources = BotKnowledgeSource::with('domain')->latest()->paginate(20)->withQueryString()
            ->through(fn (BotKnowledgeSource $source) => [
                'id' => $source->id,
                'name' => $source->name,
                'source_uri' => $source->source_uri,
                'domain_name' => $source->domain?->name,
                'type_label' => $source->typeLabel(),
                'sync_status' => $source->sync_status,
                'is_active' => (bool) $source->is_active,
                'last_error_excerpt' => $source->last_error ? Str::limit($source->last_error, 80) : null,
                'pages_count' => $source->pages_count,
                'chunks_count' => $source->chunks_count,
                'last_synced_human' => $source->last_synced_at?->diffForHumans(),
            ]);

        return Inertia::render('BotKnowledge/Sources/Index', compact('sources'));
    }

    public function create(): Response
    {
        return Inertia::render('BotKnowledge/Sources/Create', [
            'domains' => $this->domainOptions(),
        ]);
    }

    /** @return array<int, array{id: int, name: string}> */
    protected function domainOptions(): array
    {
        return BotDomain::ordered()->get(['id', 'name'])
            ->map(fn (BotDomain $d) => ['id' => $d->id, 'name' => $d->name])
            ->all();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:upload,url,site',
            'source_uri' => 'nullable|string|max:2048',
            'bot_domain_id' => 'nullable|exists:bot_domains,id',
            'audience' => 'nullable|in:customer,technical,both',
            'max_pages' => 'nullable|integer|min:1|max:200',
            'refresh_hours' => 'nullable|integer|min:1|max:8760',
            'is_active' => 'nullable|boolean',
            'file' => 'nullable|file|mimes:txt,md,pdf,docx|max:10240',
            'sync_now' => 'nullable|boolean',
        ]);

        if ($validated['type'] === BotKnowledgeSource::TYPE_UPLOAD) {
            $request->validate(['file' => 'required|file|mimes:txt,md,pdf,docx|max:10240']);
        } else {
            $request->validate(['source_uri' => 'required|url|max:2048']);
        }

        $meta = [];
        $sourceUri = $validated['source_uri'] ?? null;

        if ($validated['type'] === BotKnowledgeSource::TYPE_UPLOAD) {
            $file = $request->file('file');
            $path = $file->store('bot-knowledge-documents', 'local');

            $document = BotKnowledgeDocument::create([
                'title' => $validated['name'],
                'file_path' => $path,
                'mime' => $file->getClientMimeType(),
                'status' => BotKnowledgeDocument::STATUS_PENDING,
            ]);

            $meta = [
                'document_id' => $document->id,
                'file_path' => $path,
            ];
            $sourceUri = $path;
        }

        $source = BotKnowledgeSource::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'source_uri' => $sourceUri,
            'bot_domain_id' => $validated['bot_domain_id'] ?? null,
            'audience' => $validated['audience'] ?? BotKnowledgeSource::AUDIENCE_BOTH,
            'is_active' => $request->boolean('is_active', true),
            'max_pages' => (int) ($validated['max_pages'] ?? 50),
            'refresh_hours' => (int) ($validated['refresh_hours'] ?? 168),
            'sync_status' => BotKnowledgeSource::STATUS_PENDING,
            'meta' => $meta,
        ]);

        if ($request->boolean('sync_now', true)) {
            SyncKnowledgeSourceJob::dispatch($source->id);
        }

        return redirect()->route('admin.bot-knowledge.sources.index')
            ->with('success', 'تم إنشاء مصدر المعرفة. جارٍ المزامنة في الخلفية.');
    }

    public function show(BotKnowledgeSource $source): Response
    {
        $source->load(['domain', 'pages' => fn ($q) => $q->latest()->limit(50)]);
        $chunksCount = $source->chunks()->count();

        return Inertia::render('BotKnowledge/Sources/Show', [
            'source' => [
                'id' => $source->id,
                'name' => $source->name,
                'type_label' => $source->typeLabel(),
                'sync_status' => $source->sync_status,
                'pages_count' => $source->pages_count,
                'last_error' => $source->last_error,
            ],
            'chunksCount' => $chunksCount,
            'pages' => $source->pages->map(fn ($page) => [
                'id' => $page->id,
                'title' => $page->title,
                'url' => $page->url,
                'length' => mb_strlen((string) $page->content),
                'status' => $page->status,
            ])->values()->all(),
        ]);
    }

    public function edit(BotKnowledgeSource $source): Response
    {
        return Inertia::render('BotKnowledge/Sources/Edit', [
            'domains' => $this->domainOptions(),
            'source' => [
                'id' => $source->id,
                'name' => $source->name,
                'type' => $source->type,
                'type_label' => $source->typeLabel(),
                'source_uri' => $source->source_uri,
                'bot_domain_id' => $source->bot_domain_id,
                'audience' => $source->audience ?? BotKnowledgeSource::AUDIENCE_BOTH,
                'max_pages' => $source->max_pages,
                'refresh_hours' => $source->refresh_hours,
                'is_active' => (bool) $source->is_active,
            ],
        ]);
    }

    public function update(Request $request, BotKnowledgeSource $source)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'source_uri' => 'nullable|string|max:2048',
            'bot_domain_id' => 'nullable|exists:bot_domains,id',
            'audience' => 'nullable|in:customer,technical,both',
            'max_pages' => 'nullable|integer|min:1|max:200',
            'refresh_hours' => 'nullable|integer|min:1|max:8760',
            'is_active' => 'nullable|boolean',
        ]);

        if (in_array($source->type, [BotKnowledgeSource::TYPE_URL, BotKnowledgeSource::TYPE_SITE], true)) {
            $request->validate(['source_uri' => 'required|url|max:2048']);
        }

        $source->update([
            'name' => $validated['name'],
            'source_uri' => $validated['source_uri'] ?? $source->source_uri,
            'bot_domain_id' => $validated['bot_domain_id'] ?? null,
            'audience' => $validated['audience'] ?? $source->audience,
            'max_pages' => (int) ($validated['max_pages'] ?? $source->max_pages),
            'refresh_hours' => (int) ($validated['refresh_hours'] ?? $source->refresh_hours),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.bot-knowledge.sources.index')
            ->with('success', 'تم تحديث مصدر المعرفة.');
    }

    public function destroy(BotKnowledgeSource $source)
    {
        $meta = $source->meta ?? [];
        if (! empty($meta['file_path'])) {
            Storage::disk('local')->delete($meta['file_path']);
        }
        if (! empty($meta['document_id'])) {
            BotKnowledgeDocument::where('id', $meta['document_id'])->delete();
        }

        $source->delete();

        return redirect()->route('admin.bot-knowledge.sources.index')
            ->with('success', 'تم حذف مصدر المعرفة.');
    }

    public function sync(BotKnowledgeSource $source)
    {
        $source->update(['sync_status' => BotKnowledgeSource::STATUS_PENDING, 'last_error' => null]);
        SyncKnowledgeSourceJob::dispatch($source->id);

        return back()->with('success', 'تمت جدولة المزامنة.');
    }

    public function syncSync(BotKnowledgeSource $source, KnowledgeSourceSyncService $syncService)
    {
        try {
            $syncService->sync($source);

            return back()->with('success', 'اكتملت المزامنة بنجاح.');
        } catch (\Throwable $e) {
            return back()->with('error', 'فشلت المزامنة: '.$e->getMessage());
        }
    }

    public function preview(Request $request, KnowledgeRetriever $retriever)
    {
        $validated = $request->validate([
            'question' => 'required|string|max:1000',
        ]);

        $chunks = $retriever->retrieve($validated['question'], 6);
        $formatted = $retriever->formatForPrompt($chunks);

        return Inertia::render('BotKnowledge/Sources/Preview', [
            'question' => $validated['question'],
            'chunks' => $chunks->map(fn ($chunk) => [
                'id' => $chunk->id,
                'source_name' => $chunk->source?->name,
                'page_title' => $chunk->page?->title,
                'page_url' => $chunk->page?->url,
                'content' => $chunk->content,
            ])->values()->all(),
            'formatted' => $formatted,
        ]);
    }

    public function previewForm(): Response
    {
        return Inertia::render('BotKnowledge/Sources/PreviewForm');
    }
}
