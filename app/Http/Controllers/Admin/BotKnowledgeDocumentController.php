<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncKnowledgeSourceJob;
use App\Models\BotKnowledgeDocument;
use App\Models\BotKnowledgeSource;
use App\Services\BotKnowledge\BotKnowledgeDocumentProcessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BotKnowledgeDocumentController extends Controller
{
    public function __construct(
        private BotKnowledgeDocumentProcessor $processor
    ) {}

    public function index(): Response
    {
        $documents = BotKnowledgeDocument::latest()->paginate(20)->withQueryString()
            ->through(fn (BotKnowledgeDocument $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'extension' => strtoupper(pathinfo((string) $document->file_path, PATHINFO_EXTENSION)),
                'status' => $document->status,
                'notes' => Str::limit($document->error ?? ($document->extracted_text ? mb_strlen($document->extracted_text).' حرف مستخرج' : ''), 60),
            ]);

        return Inertia::render('BotKnowledge/Documents/Index', compact('documents'));
    }

    public function create(): Response
    {
        return Inertia::render('BotKnowledge/Documents/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:txt,md,pdf,docx|max:10240',
        ]);

        $file = $request->file('file');
        $path = $file->store('bot-knowledge-documents', 'local');

        $document = BotKnowledgeDocument::create([
            'title' => $validated['title'],
            'file_path' => $path,
            'mime' => $file->getClientMimeType(),
            'status' => BotKnowledgeDocument::STATUS_PENDING,
        ]);

        $this->processor->process($document);
        if (! $document->isProcessed()) {
            return redirect()->route('admin.bot-knowledge.documents.index')->with('error', 'رُفع المستند، لكن تعذّرت قراءته: '.$document->error);
        }

        // Also index into RAG sources/chunks for retrieval
        SyncKnowledgeSourceJob::dispatch($this->createSource($document)->id);

        return redirect()->route('admin.bot-knowledge.documents.index')
            ->with('success', 'تم رفع المستند ومعالجته وفهرسته في مصادر المعرفة.');
    }

    public function destroy(BotKnowledgeDocument $document)
    {
        // The bot must stop answering from a deleted document.
        foreach ($this->sourcesOf($document)->get() as $source) {
            $source->chunks()->delete();
            $source->pages()->delete();
            $source->delete();
        }
        \Illuminate\Support\Facades\Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return redirect()->route('admin.bot-knowledge.documents.index')
            ->with('success', 'تم حذف المستند بنجاح.');
    }

    public function reprocess(BotKnowledgeDocument $document)
    {
        $this->processor->process($document);
        if (! $document->isProcessed()) {
            return back()->with('error', 'تعذّرت قراءة المستند: '.$document->error);
        }

        $sources = $this->sourcesOf($document)->get();
        if ($sources->isEmpty()) {
            // Uploaded when the file could not be read: index it now.
            $sources = collect([$this->createSource($document)]);
        }
        $sources->each(fn (BotKnowledgeSource $source) => SyncKnowledgeSourceJob::dispatch($source->id));

        return back()->with('success', 'أُعيدت معالجة المستند وفهرسته.');
    }

    private function sourcesOf(BotKnowledgeDocument $document): Builder
    {
        return BotKnowledgeSource::query()->where('type', BotKnowledgeSource::TYPE_UPLOAD)->where('meta->document_id', $document->id);
    }

    private function createSource(BotKnowledgeDocument $document): BotKnowledgeSource
    {
        return BotKnowledgeSource::create([
            'name' => $document->title,
            'type' => BotKnowledgeSource::TYPE_UPLOAD,
            'source_uri' => $document->file_path,
            'is_active' => true,
            'sync_status' => BotKnowledgeSource::STATUS_PENDING,
            'meta' => ['document_id' => $document->id, 'file_path' => $document->file_path],
        ]);
    }
}
