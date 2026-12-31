<?php

use App\Jobs\EmbedKnowledgeChunksJob;
use App\Jobs\SyncKnowledgeSourceJob;
use App\Models\BotKnowledgeDocument;
use App\Models\BotKnowledgeSource;
use App\Models\User;
use App\Services\Ai\AiPanelConfigService;
use App\Services\BotKnowledge\DocumentTextExtractor;
use App\Services\BotKnowledge\KnowledgeRetriever;
use App\Services\BotKnowledge\KnowledgeSourceSyncService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('local');
    $this->embeddingsUp = true;
    Embeddings::fake(fn () => $this->embeddingsUp ? [array_fill(0, 8, 0.5)] : throw new RuntimeException('no key'));
});

function textSource(string $text): BotKnowledgeSource
{
    Storage::disk('local')->put('k.txt', $text);

    return BotKnowledgeSource::create([
        'name' => 'الرسوم', 'type' => 'upload', 'source_uri' => 'k.txt', 'audience' => 'both', 'is_active' => true,
        'sync_status' => 'pending', 'meta' => ['file_path' => 'k.txt'],
    ]);
}

function makeDocx(string $body): string
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
    $zip->close();
    $contents = file_get_contents($path);
    unlink($path);

    return $contents;
}

/** A small valid PDF whose text is compressed, like every PDF made by Word or a browser. */
function makeCompressedPdf(string $text): string
{
    $stream = gzcompress("BT /F1 12 Tf 72 720 Td ({$text}) Tj ET");
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length '.strlen($stream)." /Filter /FlateDecode >>\nstream\n{$stream}\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n".implode('', array_map(fn ($o) => sprintf("%010d 00000 n \n", $o), $offsets));

    return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

describe('reading documents', function () {
    it('reads a compressed PDF', function () {
        exec('pdftotext -v 2>&1', $output, $code);
        if (! str_contains(implode($output), 'pdftotext version')) {
            $this->markTestSkipped('pdftotext is not installed here (it is in the Docker image).');
        }

        expect(app(DocumentTextExtractor::class)->extract(makeCompressedPdf('Course fees are 100 dollars'), 'pdf'))
            ->toBe('Course fees are 100 dollars');
    });

    it('explains a PDF it cannot read', function () {
        config(['services.pdftotext.binary' => 'no-such-program']);
        app(DocumentTextExtractor::class)->extract('%PDF-1.4', 'pdf');
    })->throws(RuntimeException::class, 'تعذّرت قراءة ملف PDF');

    it('turns Arabic presentation glyphs of PDFs into normal letters', function () {
        $clean = new ReflectionMethod(DocumentTextExtractor::class, 'cleanPdfText');

        expect($clean->invoke(app(DocumentTextExtractor::class), "\u{202B}\u{FEE3}\u{FEAE}\u{FEA3}\u{FE92}\u{FE8E}\u{202C} 100"))->toBe('مرحبا 100');
    });

    it('reads Word paragraphs and keeps table rows together', function () {
        $p = fn (string ...$runs) => '<w:p>'.implode('', array_map(fn ($r) => '<w:r><w:t xml:space="preserve">'.$r.'</w:t></w:r>', $runs)).'</w:p>';
        $docx = makeDocx($p('أهلاً ', 'بكم').'<w:tbl><w:tr><w:tc>'.$p('دورة لارافيل').'</w:tc><w:tc>'.$p('100 دولار').'</w:tc></w:tr></w:tbl>'.$p('النهاية'));

        expect(app(DocumentTextExtractor::class)->extract($docx, 'docx'))->toBe("أهلاً بكم\nدورة لارافيل | 100 دولار\nالنهاية");
    });

    it('reads old Windows Arabic text files', function () {
        expect(app(DocumentTextExtractor::class)->extract(iconv('UTF-8', 'Windows-1256', 'مرحبا'), 'txt'))->toBe('مرحبا');
    });
});

describe('indexing', function () {
    it('finds knowledge saved before the AI key existed, and tells the admin it is not fully indexed', function () {
        $this->embeddingsUp = false;
        $source = textSource('رسوم دورة لارافيل هي 100 دولار');
        app(KnowledgeSourceSyncService::class)->sync($source);
        expect($source->fresh()->last_error)->toBe(BotKnowledgeSource::NOTE_NOT_EMBEDDED);

        // The key is added, the content is still found (by its words) ...
        $this->embeddingsUp = true;
        expect(app(KnowledgeRetriever::class)->retrieve('كم رسوم دورة لارافيل؟', 5, 0.25, 'customer'))->toHaveCount(1);

        // ... and then indexed in the background.
        app()->call([new EmbedKnowledgeChunksJob, 'handle']);
        expect($source->chunks()->first()->embedding)->toHaveCount(8)
            ->and($source->fresh()->last_error)->toBeNull()
            ->and(app(KnowledgeRetriever::class)->retrieve('سعر', 5, 0.25, 'customer'))->toHaveCount(1);
    });

    it('keeps answering from the old content while a source refreshes or when it fails', function () {
        $source = textSource('رسوم دورة لارافيل هي 100 دولار');
        app(KnowledgeSourceSyncService::class)->sync($source);
        Storage::disk('local')->delete('k.txt');
        expect(fn () => app(KnowledgeSourceSyncService::class)->sync($source))->toThrow(RuntimeException::class);

        expect($source->fresh()->sync_status)->toBe('failed')
            ->and(app(KnowledgeRetriever::class)->retrieve('كم الرسوم؟', 5, 0.25, 'customer'))->toHaveCount(1);
    });

    it('indexes missing knowledge after the AI settings are saved', function () {
        Queue::fake();
        $this->app->useStoragePath(sys_get_temp_dir().'/panel-'.uniqid());
        app(AiPanelConfigService::class)->savePanel(['providers' => ['openai' => ['key' => 'x']]]);

        Queue::assertPushed(EmbedKnowledgeChunksJob::class);
    });
});

describe('documents page', function () {
    beforeEach(function () {
        Queue::fake();
        $this->actingAs(User::factory()->create(['is_active' => true])->assignRole(Role::findOrCreate('admin')));
    });

    it('accepts Word files and stops using a document once it is deleted', function () {
        $file = UploadedFile::fake()->createWithContent('prices.docx', makeDocx('<w:p><w:r><w:t>السعر 100</w:t></w:r></w:p>'));
        $this->post(route('admin.bot-knowledge.documents.store'), ['title' => 'الأسعار', 'file' => $file])->assertSessionHas('success');

        $document = BotKnowledgeDocument::sole();
        expect($document->extracted_text)->toBe('السعر 100');
        Queue::assertPushed(SyncKnowledgeSourceJob::class, 1);

        $this->delete(route('admin.bot-knowledge.documents.destroy', $document));
        expect(BotKnowledgeSource::count())->toBe(0);
    });

    it('says so when a file could not be read, instead of reporting success', function () {
        config(['services.pdftotext.binary' => 'no-such-program']);
        $file = UploadedFile::fake()->createWithContent('scan.pdf', makeCompressedPdf('x'));
        $this->post(route('admin.bot-knowledge.documents.store'), ['title' => 'مسح', 'file' => $file])->assertSessionHas('error');

        expect(BotKnowledgeSource::count())->toBe(0);
    });
});

it('uses the environment key when the panel has none, and the panel key first', function () {
    $defaults = ['openai' => ['driver' => 'openai', 'key' => 'env-key']];

    expect(AiPanelConfigService::withDefaultKeys(['openai' => ['key' => null]], $defaults)['openai']['key'])->toBe('env-key')
        ->and(AiPanelConfigService::withDefaultKeys(['openai' => ['key' => 'panel']], $defaults)['openai']['key'])->toBe('panel');
});
