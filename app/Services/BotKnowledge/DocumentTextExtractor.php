<?php

namespace App\Services\BotKnowledge;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Normalizer;
use RuntimeException;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Plain text from the documents the team uploads: .txt / .md as they are, .docx from its XML,
 * .pdf through the `pdftotext` program (installed in the Docker image; handles compressed and Arabic files).
 */
class DocumentTextExtractor
{
    public const EXTENSIONS = ['txt', 'md', 'pdf', 'docx'];

    /** Uncompressed size limit of a .docx body (protects memory from malicious archives). */
    private const MAX_DOCX_XML_BYTES = 50 * 1024 * 1024;

    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** @throws RuntimeException with a message for the admin */
    public function extract(string $contents, string $extension): string
    {
        $text = match (strtolower($extension)) {
            'txt', 'md' => $this->toUtf8($contents),
            'docx' => $this->withTempFile($contents, fn (string $path) => $this->docx($path)),
            'pdf' => $this->withTempFile($contents, fn (string $path) => $this->pdf($path)),
            default => throw new RuntimeException("صيغة الملف (.$extension) غير مدعومة. الصيغ المدعومة: txt و md و pdf و docx."),
        };

        $text = trim(preg_replace('/\R/u', "\n", $text) ?? $text);
        if ($text === '') {
            throw new RuntimeException(strtolower($extension) === 'pdf'
                ? 'لم يتم العثور على نص في ملف PDF. إن كان صوراً ممسوحة ضوئياً فارفع نسخة نصية منه (Word أو txt).'
                : 'لم يتم العثور على نص قابل للاستخراج في هذا الملف.');
        }

        return $text;
    }

    private function toUtf8(string $contents): string
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        // Older Arabic Windows text files.
        return mb_check_encoding($contents, 'UTF-8') ? $contents : (string) iconv('Windows-1256', 'UTF-8//IGNORE', $contents);
    }

    private function pdf(string $path): string
    {
        $process = new Process([(string) config('services.pdftotext.binary', 'pdftotext'), '-enc', 'UTF-8', '-q', $path, '-']);
        $process->setTimeout(60);

        try {
            $process->run();
        } catch (ExceptionInterface $e) {
            throw new RuntimeException('تعذّرت قراءة ملف PDF على السيرفر. ارفع الملف بصيغة Word أو txt.', 0, $e);
        }

        // 127 / 1 with a shell message: the program is missing; other codes: damaged or protected file.
        if (! $process->isSuccessful()) {
            throw new RuntimeException('تعذّرت قراءة ملف PDF (قد يكون تالفاً أو محمياً، أو أن برنامج pdftotext غير مثبت على السيرفر). ارفع الملف بصيغة Word أو txt.');
        }

        return $this->cleanPdfText($process->getOutput());
    }

    /** PDFs often store Arabic as presentation glyphs ("ﻣﺮﺣﺒﺎ") with direction marks: search needs normal letters. */
    private function cleanPdfText(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        $text = preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $text) ?? $text;
        $text = str_replace("\f", "\n", $text);

        return preg_replace_callback(
            '/[\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFC}]+/u',
            fn (array $m) => Normalizer::normalize($m[0], Normalizer::FORM_KC) ?: $m[0],
            $text,
        ) ?? $text;
    }

    private function docx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('ملف Word تالف أو غير صالح.');
        }

        try {
            $stat = $zip->statName('word/document.xml');
            if ($stat === false || $stat['size'] > self::MAX_DOCX_XML_BYTES) {
                throw new RuntimeException('ملف Word غير صالح أو كبير جداً.');
            }
            $xml = (string) $zip->getFromName('word/document.xml');
        } finally {
            $zip->close();
        }

        $dom = new DOMDocument;
        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE)) {
            throw new RuntimeException('تعذّرت قراءة محتوى ملف Word.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::WORD_NS);

        $lines = [];
        foreach ($xpath->query('//w:body//w:p[not(ancestor::w:tbl)] | //w:body//w:tr') ?: [] as $node) {
            /** @var DOMElement $node */
            if ($node->localName === 'tr') {
                // A table row stays on one line, so a price keeps its label.
                $cells = [];
                foreach ($xpath->query('./w:tc', $node) ?: [] as $cell) {
                    $cells[] = trim($this->docxText($xpath, $cell));
                }
                $lines[] = implode(' | ', array_filter($cells, fn (string $c) => $c !== ''));
            } else {
                $lines[] = trim($this->docxText($xpath, $node));
            }
        }

        return implode("\n", array_filter($lines, fn (string $l) => $l !== ''));
    }

    private function docxText(DOMXPath $xpath, DOMElement $node): string
    {
        $text = '';
        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br | .//w:p', $node) ?: [] as $part) {
            $text .= $part->localName === 't' ? $part->textContent : ' ';
        }

        return preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
    }

    /** @param  callable(string): string  $read */
    private function withTempFile(string $contents, callable $read): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kb_');
        file_put_contents($path, $contents);

        try {
            return $read($path);
        } finally {
            @unlink($path);
        }
    }
}
