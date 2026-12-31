<?php

use App\Services\WhatsApp\AutoReply\ReplyPart;
use App\Services\WhatsApp\AutoReply\WhatsAppReplyComposer;

function composeReply(string $reply, int $maxChars = 1500, int $maxChunks = 6, int $minLines = 25): array
{
    return array_map(fn (ReplyPart $p) => $p->toArray(), (new WhatsAppReplyComposer)->compose($reply, $maxChars, $maxChunks, $minLines));
}

it('keeps a plain short answer as a single message', function () {
    expect(composeReply('الجواب هنا.'))->toBe([['type' => 'text', 'text' => 'الجواب هنا.']]);
});

it('keeps a short code block inline, without the language tag, and never splits it', function () {
    $code = implode("\n\n", array_map(fn ($i) => "echo {$i};", range(1, 10))); // blank lines inside the code
    $parts = composeReply("الحل:\n\n```php\n{$code}\n```\n\nانتهى.", maxChars: 120);

    $texts = array_column($parts, 'text');
    $withCode = array_values(array_filter($texts, fn ($t) => str_contains($t, 'echo 1;')));

    expect(array_column($parts, 'type'))->each->toBe('text')
        ->and($withCode)->toHaveCount(1)
        ->and($withCode[0])->toContain("```\necho 1;")->toContain('echo 10;')->not->toContain('```php');
});

it('sends a long code block as a file named after its language', function () {
    $code = implode("\n", array_map(fn ($i) => "print({$i})", range(1, 30)));
    $parts = composeReply("هذا هو الحل:\n\n```python\n{$code}\n```\n\nشغّله بـ python.");

    expect($parts)->toHaveCount(2)
        ->and($parts[0]['type'])->toBe('text')
        ->and($parts[0]['text'])->toContain('solution.py')->toContain('شغّله')->not->toContain('print(1)')
        ->and($parts[1])->toBe(['type' => 'document', 'text' => $code."\n", 'file_name' => 'solution.py']);
});

it('numbers several code files and uses txt for unknown languages', function () {
    $long = implode("\n", range(1, 30));
    $parts = composeReply("```\n{$long}\n```\n\nو\n\n```js\n{$long}\n```");

    expect(array_column(array_filter($parts, fn ($p) => $p['type'] === 'document'), 'file_name'))
        ->toBe(['solution-1.txt', 'solution-2.js']);
});

it('puts what does not fit into answer.md instead of dropping it', function () {
    $paragraphs = array_map(fn ($i) => "فقرة رقم {$i} ".str_repeat('نص ', 30), range(1, 10));
    $parts = composeReply(implode("\n\n", $paragraphs), maxChars: 150, maxChunks: 3);

    $texts = array_filter($parts, fn ($p) => $p['type'] === 'text');
    $file = collect($parts)->firstWhere('type', 'document');

    expect($texts)->toHaveCount(3)
        ->and(end($texts)['text'])->toContain('answer.md')
        ->and($file['file_name'])->toBe('answer.md')
        ->and($file['text'])->toContain('فقرة رقم 10');

    // Nothing is lost: every paragraph is in a message or in the file.
    $all = implode("\n", array_column($parts, 'text'));
    foreach (range(1, 10) as $i) {
        expect($all)->toContain("فقرة رقم {$i} ");
    }
});

it('treats an unclosed code fence as code until the end', function () {
    $parts = composeReply("خذ:\n\n```php\necho 1;\necho 2;");

    expect(implode("\n", array_column($parts, 'text')))->toContain("```\necho 1;\necho 2;\n```");
});
