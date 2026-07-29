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

class BotKnowledgeSourceController extends Controller
{
    public function index()
    {
        $sources = BotKnowledgeSource::with('domain')->latest()->paginate(20);

        return view('admin.pages.bot-knowledge.sources.index', compact('sources'));
    }

    public function create()
    {
        $domains = BotDomain::ordered()->get();

        return view('admin.pages.bot-knowledge.sources.create', compact('domains'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:upload,url,site',
            'source_uri' => 'nullable|string|max:2048',
            'bot_domain_id' => 'nullable|exists:bot_domains,id',
            'max_pages' => 'nullable|integer|min:1|max:200',
            'refresh_hours' => 'nullable|integer|min:1|max:8760',
            'is_active' => 'nullable|boolean',
            'file' => 'nullable|file|mimes:txt,md,pdf|max:10240',
            'sync_now' => 'nullable|boolean',
        ]);

        if ($validated['type'] === BotKnowledgeSource::TYPE_UPLOAD) {
            $request->validate(['file' => 'required|file|mimes:txt,md,pdf|max:10240']);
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

    public function show(BotKnowledgeSource $source)
    {
        $source->load(['domain', 'pages' => fn ($q) => $q->latest()->limit(50)]);
        $chunksCount = $source->chunks()->count();

        return view('admin.pages.bot-knowledge.sources.show', compact('source', 'chunksCount'));
    }

    public function edit(BotKnowledgeSource $source)
    {
        $domains = BotDomain::ordered()->get();

        return view('admin.pages.bot-knowledge.sources.edit', compact('source', 'domains'));
    }

    public function update(Request $request, BotKnowledgeSource $source)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'source_uri' => 'nullable|string|max:2048',
            'bot_domain_id' => 'nullable|exists:bot_domains,id',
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

        return view('admin.pages.bot-knowledge.sources.preview', [
            'question' => $validated['question'],
            'chunks' => $chunks,
            'formatted' => $formatted,
        ]);
    }

    public function previewForm()
    {
        return view('admin.pages.bot-knowledge.sources.preview-form');
    }
}
