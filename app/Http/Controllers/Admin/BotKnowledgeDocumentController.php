<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotKnowledgeDocument;
use App\Services\BotKnowledge\BotKnowledgeDocumentProcessor;
use Illuminate\Http\Request;

class BotKnowledgeDocumentController extends Controller
{
    public function __construct(
        private BotKnowledgeDocumentProcessor $processor
    ) {}

    public function index()
    {
        $documents = BotKnowledgeDocument::latest()->paginate(20);

        return view('admin.pages.bot-knowledge.documents.index', compact('documents'));
    }

    public function create()
    {
        return view('admin.pages.bot-knowledge.documents.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:txt,md,pdf|max:10240',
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

        // Also index into RAG sources/chunks for retrieval
        $source = \App\Models\BotKnowledgeSource::create([
            'name' => $validated['title'],
            'type' => \App\Models\BotKnowledgeSource::TYPE_UPLOAD,
            'source_uri' => $path,
            'is_active' => true,
            'sync_status' => \App\Models\BotKnowledgeSource::STATUS_PENDING,
            'meta' => [
                'document_id' => $document->id,
                'file_path' => $path,
            ],
        ]);
        \App\Jobs\SyncKnowledgeSourceJob::dispatch($source->id);

        return redirect()->route('admin.bot-knowledge.documents.index')
            ->with('success', 'تم رفع المستند ومعالجته وفهرسته في مصادر المعرفة.');
    }

    public function destroy(BotKnowledgeDocument $document)
    {
        \Illuminate\Support\Facades\Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return redirect()->route('admin.bot-knowledge.documents.index')
            ->with('success', 'تم حذف المستند بنجاح.');
    }

    public function reprocess(BotKnowledgeDocument $document)
    {
        $this->processor->process($document);

        return back()->with('success', 'أُعيدت معالجة المستند.');
    }
}
