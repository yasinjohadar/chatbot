<?php

namespace App\Services\BotKnowledge;

use App\Models\BotKnowledgeDocument;
use Illuminate\Support\Facades\Storage;

/**
 * Extracts plain text from uploaded knowledge documents so it can be
 * injected into the WhatsApp auto-reply AI system prompt.
 *
 * Full support: .txt / .md (read as-is).
 * Best-effort support: .pdf (naive text-object extraction — works for
 * simple, non-scanned PDFs only; anything else should be re-uploaded as
 * .txt/.md for reliable results).
 */
class BotKnowledgeDocumentProcessor
{
    public function process(BotKnowledgeDocument $document): void
    {
        try {
            $extension = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION));
            $contents = Storage::disk('local')->get($document->file_path);

            if ($contents === null) {
                throw new \RuntimeException('تعذّر قراءة الملف من التخزين.');
            }

            $text = match ($extension) {
                'txt', 'md' => $this->normalizeText($contents),
                'pdf' => $this->extractFromPdf($contents),
                default => null,
            };

            if ($text === null) {
                $document->update([
                    'status' => BotKnowledgeDocument::STATUS_FAILED,
                    'error' => "صيغة الملف (.$extension) غير مدعومة حالياً. استخدم .txt أو .md لأفضل النتائج.",
                ]);

                return;
            }

            if (trim($text) === '') {
                $document->update([
                    'status' => BotKnowledgeDocument::STATUS_FAILED,
                    'error' => 'لم يتم العثور على نص قابل للاستخراج في هذا الملف.',
                ]);

                return;
            }

            $document->update([
                'status' => BotKnowledgeDocument::STATUS_PROCESSED,
                'extracted_text' => $text,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            $document->update([
                'status' => BotKnowledgeDocument::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function normalizeText(string $contents): string
    {
        $text = preg_replace('/\R/u', "\n", $contents) ?? $contents;

        return trim($text);
    }

    /**
     * Very small, dependency-free best-effort PDF text extraction.
     * Reads text shown via Tj/TJ operators inside PDF content streams.
     * Not reliable for scanned/complex PDFs — recommend .txt/.md instead.
     */
    protected function extractFromPdf(string $contents): string
    {
        $text = '';

        if (preg_match_all('/\((?:[^()\\\\]|\\\\.)*\)\s*Tj/u', $contents, $matches)) {
            foreach ($matches[0] as $match) {
                $inner = preg_replace('/\)\s*Tj$/', '', preg_replace('/^\(/', '', $match));
                $text .= $this->decodePdfLiteral($inner).' ';
            }
        }

        if (preg_match_all('/\[(.*?)\]\s*TJ/us', $contents, $matches)) {
            foreach ($matches[1] as $group) {
                if (preg_match_all('/\((?:[^()\\\\]|\\\\.)*\)/u', $group, $pieces)) {
                    foreach ($pieces[0] as $piece) {
                        $inner = trim($piece, '()');
                        $text .= $this->decodePdfLiteral($inner);
                    }
                    $text .= ' ';
                }
            }
        }

        return $this->normalizeText($text);
    }

    protected function decodePdfLiteral(string $value): string
    {
        return str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $value);
    }
}
