<?php

namespace App\Services\BotKnowledge;

class KnowledgeChunker
{
    public function __construct(
        private int $targetChars = 700,
        private int $overlapChars = 80,
    ) {}

    /**
     * @return string[]
     */
    public function chunk(string $text): array
    {
        $text = trim(preg_replace("/\s+/u", ' ', $text) ?? $text);
        if ($text === '') {
            return [];
        }

        if (mb_strlen($text) <= $this->targetChars) {
            return [$text];
        }

        $chunks = [];
        $length = mb_strlen($text);
        $offset = 0;

        while ($offset < $length) {
            $slice = mb_substr($text, $offset, $this->targetChars);
            if ($slice === '') {
                break;
            }

            // Prefer break at sentence/space near the end
            if ($offset + $this->targetChars < $length) {
                $breakAt = max(
                    mb_strrpos($slice, '. ') ?: 0,
                    mb_strrpos($slice, '。') ?: 0,
                    mb_strrpos($slice, ' ') ?: 0,
                );
                if ($breakAt > (int) ($this->targetChars * 0.5)) {
                    $slice = mb_substr($slice, 0, $breakAt + 1);
                }
            }

            $chunks[] = trim($slice);
            $advance = max(1, mb_strlen($slice) - $this->overlapChars);
            $offset += $advance;

            if (count($chunks) >= 500) {
                break;
            }
        }

        return array_values(array_filter($chunks));
    }
}
