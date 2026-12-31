<?php

namespace App\Services\WhatsApp\AutoReply;

/** One outgoing piece of a reply: a text message or a text file (long code, overflow). */
final class ReplyPart
{
    public const TEXT = 'text';

    public const DOCUMENT = 'document';

    private function __construct(
        public readonly string $type,
        public readonly string $text,
        public readonly ?string $fileName = null,
    ) {}

    public static function text(string $text): self
    {
        return new self(self::TEXT, $text);
    }

    /** @param  string  $content  the file's text content */
    public static function document(string $fileName, string $content): self
    {
        return new self(self::DOCUMENT, $content, $fileName);
    }

    /** @param  array{type: string, text: string, file_name?: string}  $data  from toArray() */
    public static function fromArray(array $data): self
    {
        return new self($data['type'], $data['text'], $data['file_name'] ?? null);
    }

    public function isDocument(): bool
    {
        return $this->type === self::DOCUMENT;
    }

    public function toArray(): array
    {
        return array_filter(['type' => $this->type, 'text' => $this->text, 'file_name' => $this->fileName], fn ($v) => $v !== null);
    }
}
