<?php

namespace App\Services\BotKnowledge;

use App\Models\BotKnowledgeDocument;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Reads an uploaded knowledge document and stores its plain text (or why it could not be read). */
class BotKnowledgeDocumentProcessor
{
    public function __construct(private DocumentTextExtractor $extractor) {}

    public function process(BotKnowledgeDocument $document): void
    {
        try {
            $contents = Storage::disk('local')->get($document->file_path);
            if ($contents === null) {
                throw new RuntimeException('تعذّر قراءة الملف من التخزين.');
            }

            $document->update([
                'status' => BotKnowledgeDocument::STATUS_PROCESSED,
                'extracted_text' => $this->extractor->extract($contents, pathinfo($document->file_path, PATHINFO_EXTENSION)),
                'error' => null,
            ]);
        } catch (Throwable $e) {
            $document->update([
                'status' => BotKnowledgeDocument::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
