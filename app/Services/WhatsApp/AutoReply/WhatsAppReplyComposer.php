<?php

namespace App\Services\WhatsApp\AutoReply;

/**
 * Turns the model's answer into WhatsApp messages and files, without ever dropping content:
 *
 * - short code blocks stay inline (WhatsApp ``` monospace) and are never split across messages;
 * - code blocks of at least $codeFileMinLines lines are sent as a file (solution.php, ...);
 * - text is packed into messages of up to $maxChars, split between paragraphs, then lines;
 * - what does not fit in $maxChunks messages goes into answer.md instead of being cut off.
 */
class WhatsAppReplyComposer
{
    private const OVERFLOW_FILE = 'answer.md';

    private const EXTENSIONS = [
        'php' => 'php', 'blade' => 'php',
        'js' => 'js', 'javascript' => 'js', 'node' => 'js', 'jsx' => 'jsx',
        'ts' => 'ts', 'typescript' => 'ts', 'tsx' => 'tsx',
        'py' => 'py', 'python' => 'py',
        'java' => 'java', 'kotlin' => 'kt', 'kt' => 'kt', 'swift' => 'swift', 'dart' => 'dart',
        'c' => 'c', 'cpp' => 'cpp', 'c++' => 'cpp', 'cs' => 'cs', 'csharp' => 'cs', 'c#' => 'cs',
        'go' => 'go', 'golang' => 'go', 'rust' => 'rs', 'rs' => 'rs', 'ruby' => 'rb', 'rb' => 'rb',
        'sql' => 'sql', 'mysql' => 'sql', 'html' => 'html', 'css' => 'css', 'scss' => 'scss', 'vue' => 'vue',
        'json' => 'json', 'yaml' => 'yml', 'yml' => 'yml', 'xml' => 'xml',
        'sh' => 'sh', 'bash' => 'sh', 'shell' => 'sh', 'zsh' => 'sh', 'powershell' => 'ps1', 'ps1' => 'ps1',
        'dockerfile' => 'Dockerfile', 'md' => 'md', 'markdown' => 'md',
    ];

    /**
     * @return ReplyPart[] in sending order
     */
    public function compose(string $reply, int $maxChars, int $maxChunks, int $codeFileMinLines): array
    {
        $reply = trim(preg_replace("/\r\n?/", "\n", $reply) ?? '');
        if ($reply === '') {
            return [];
        }

        $maxChars = max(100, $maxChars);
        $maxChunks = max(1, $maxChunks);
        $codeFileMinLines = max(1, $codeFileMinLines);

        [$units, $files] = $this->units($reply, $maxChars, $codeFileMinLines);
        $chunks = $this->pack($units, $maxChars);

        return $this->toParts($chunks, $files, $maxChunks);
    }

    /**
     * Split the reply into atomic units (paragraph pieces, inline code blocks, file references).
     *
     * @return array{0: array<int, array{text: string, files: string[]}>, 1: array<string, string>}
     */
    private function units(string $reply, int $maxChars, int $codeFileMinLines): array
    {
        $units = [];
        $files = [];
        $codeBlocks = [];

        // Fenced blocks; an unclosed fence runs to the end of the reply.
        preg_match_all('/```([^\n`]*)\n(.*?)(?:```|\z)/s', $reply, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $cursor = 0;
        foreach ($matches as $match) {
            [$whole, $offset] = $match[0];
            $this->addText($units, substr($reply, $cursor, $offset - $cursor), $maxChars);
            $cursor = $offset + strlen($whole);

            $code = rtrim($match[2][0], "\n");
            if (trim($code) === '') {
                continue;
            }
            $codeBlocks[] = ['lang' => strtolower(trim($match[1][0])), 'code' => $code, 'unit' => count($units)];
            $units[] = ['text' => '', 'files' => []]; // filled below, once file names are known
        }
        $this->addText($units, substr($reply, $cursor), $maxChars);

        $long = array_filter($codeBlocks, fn ($b) => substr_count($b['code'], "\n") + 1 >= $codeFileMinLines);
        $n = 0;
        foreach ($codeBlocks as $block) {
            if (in_array($block, $long, true)) {
                $n++;
                $name = 'solution'.(count($long) > 1 ? '-'.$n : '').$this->extensionFor($block['lang']);
                $files[$name] = $block['code']."\n";
                $units[$block['unit']] = ['text' => "📎 الكود كاملاً في الملف *{$name}*", 'files' => [$name]];
            } else {
                // WhatsApp shows a language tag after ``` literally, so inline blocks go without it.
                $units[$block['unit']] = ['text' => "```\n{$block['code']}\n```", 'files' => []];
            }
        }

        return [$units, $files];
    }

    /** @param  array<int, array{text: string, files: string[]}>  $units */
    private function addText(array &$units, string $text, int $maxChars): void
    {
        foreach (preg_split("/\n{2,}/", $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            foreach ($this->splitLong($paragraph, $maxChars) as $piece) {
                $units[] = ['text' => $piece, 'files' => []];
            }
        }
    }

    /** Split an over-long paragraph between lines, then between words. @return string[] */
    private function splitLong(string $text, int $maxChars): array
    {
        if (mb_strlen($text) <= $maxChars) {
            return [$text];
        }

        $parts = [];
        $current = '';
        foreach (explode("\n", $text) as $line) {
            foreach ($this->splitLine($line, $maxChars) as $piece) {
                $candidate = $current === '' ? $piece : $current."\n".$piece;
                if (mb_strlen($candidate) > $maxChars && $current !== '') {
                    $parts[] = $current;
                    $current = $piece;
                } else {
                    $current = $candidate;
                }
            }
        }
        if (trim($current) !== '') {
            $parts[] = $current;
        }

        return array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));
    }

    /** @return string[] */
    private function splitLine(string $line, int $maxChars): array
    {
        $pieces = [];
        while (mb_strlen($line) > $maxChars) {
            $slice = mb_substr($line, 0, $maxChars);
            $breakAt = mb_strrpos($slice, ' ');
            $cut = ($breakAt !== false && $breakAt > $maxChars / 2) ? $breakAt : $maxChars;
            $pieces[] = rtrim(mb_substr($line, 0, $cut));
            $line = ltrim(mb_substr($line, $cut));
        }
        $pieces[] = $line;

        return $pieces;
    }

    /**
     * Greedily pack units into messages; a unit is never split (an inline code block longer
     * than $maxChars simply gets a message of its own).
     *
     * @return array<int, array{text: string, files: string[]}>
     */
    private function pack(array $units, int $maxChars): array
    {
        $chunks = [];
        $current = null;
        foreach ($units as $unit) {
            if ($unit['text'] === '') {
                continue;
            }
            if ($current !== null && mb_strlen($current['text']."\n\n".$unit['text']) <= $maxChars) {
                $current['text'] .= "\n\n".$unit['text'];
                $current['files'] = [...$current['files'], ...$unit['files']];

                continue;
            }
            if ($current !== null) {
                $chunks[] = $current;
            }
            $current = $unit;
        }
        if ($current !== null) {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * @param  array<int, array{text: string, files: string[]}>  $chunks
     * @param  array<string, string>  $files
     * @return ReplyPart[]
     */
    private function toParts(array $chunks, array $files, int $maxChunks): array
    {
        $overflow = [];
        if (count($chunks) > $maxChunks) {
            $overflow = array_slice($chunks, $maxChunks - 1);
            $chunks = array_slice($chunks, 0, $maxChunks - 1);
            $chunks[] = ['text' => '📎 بقية الرد في الملف *'.self::OVERFLOW_FILE.'*', 'files' => []];
        }

        $parts = [];
        $sent = [];
        $sendFiles = function (array $names) use (&$parts, &$sent, $files) {
            foreach ($names as $name) {
                if (isset($files[$name]) && ! isset($sent[$name])) {
                    $parts[] = ReplyPart::document($name, $files[$name]);
                    $sent[$name] = true;
                }
            }
        };

        foreach ($chunks as $chunk) {
            $parts[] = ReplyPart::text($chunk['text']);
            $sendFiles($chunk['files']);
        }

        if ($overflow !== []) {
            $parts[] = ReplyPart::document(self::OVERFLOW_FILE, implode("\n\n", array_column($overflow, 'text'))."\n");
            $sendFiles(array_merge(...array_column($overflow, 'files')));
        }

        // Safety net: every extracted file is sent, even if its reference was lost.
        $sendFiles(array_keys($files));

        return $parts;
    }

    private function extensionFor(string $lang): string
    {
        $ext = self::EXTENSIONS[$lang] ?? 'txt';

        return $ext === 'Dockerfile' ? '.dockerfile' : '.'.$ext;
    }
}
