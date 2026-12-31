<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\Evolution\EvolutionService;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Transcription;
use Throwable;

/**
 * Makes voice notes and images understandable to the assistant:
 * voice → Arabic transcript (stored on the message), image → prompt attachment.
 */
class InboundMedia
{
    /** Larger files are ignored (cost / latency). */
    public const MAX_BYTES = 10 * 1024 * 1024;

    /** Text files are inlined up to this size (head + tail beyond it). */
    public const MAX_TEXT_BYTES = 100 * 1024;

    public const TEXT_EXTENSIONS = [
        'txt', 'log', 'md', 'csv', 'json', 'xml', 'yml', 'yaml', 'ini', 'env', 'conf', 'cfg', 'toml', 'sql',
        'php', 'blade', 'js', 'jsx', 'ts', 'tsx', 'mjs', 'cjs', 'vue', 'html', 'htm', 'css', 'scss',
        'py', 'java', 'kt', 'kts', 'swift', 'dart', 'c', 'h', 'cpp', 'hpp', 'cc', 'cs', 'go', 'rs', 'rb', 'pl', 'r', 'm',
        'sh', 'bash', 'ps1', 'bat', 'gradle', 'properties', 'dockerfile', 'gitignore', 'lock',
    ];

    public function __construct(private EvolutionService $evolution) {}

    /**
     * Transcribe a voice note once; the transcript becomes the message body (so it is also in the chat memory).
     */
    public function transcribe(WhatsAppMessage $message, string $instanceName): ?string
    {
        if (($message->payload['transcript'] ?? null) !== null) {
            return $message->payload['transcript'] ?: null;
        }

        $media = $this->download($message, $instanceName);
        $text = null;

        if ($media) {
            try {
                $text = trim(Transcription::fromBase64($media['base64'], $media['mime'])->language('ar')->generate()->text) ?: null;
            } catch (Throwable $e) {
                Log::channel('whatsapp')->warning('AutoResponder: transcription failed', ['message_id' => $message->id, 'error' => $e->getMessage()]);
            }
        }

        // Remember the attempt (empty string = failed) so retries do not pay twice.
        $message->update([
            'payload' => array_merge($message->payload ?? [], ['transcript' => $text ?? '']),
            'body' => $text ?? $message->body,
        ]);

        return $text;
    }

    public function imageAttachment(WhatsAppMessage $message, string $instanceName): ?\Laravel\Ai\Files\Base64Image
    {
        $media = $this->download($message, $instanceName);

        return $media ? Image::fromBase64($media['base64'], $media['mime']) : null;
    }

    /**
     * A file the student sent, made readable for the assistant:
     * - code / text / logs → ['kind' => 'text', 'text' => fenced content (head + tail when large)]
     * - PDF → ['kind' => 'pdf', 'attachment' => Base64Document]
     * - anything else (Word, zip, …) or a failed download → ['kind' => 'unsupported'].
     *
     * @return array{kind: string, name: string, text?: string, attachment?: \Laravel\Ai\Files\Base64Document}
     */
    public function document(WhatsAppMessage $message, string $instanceName): array
    {
        $record = $message->payload['provider_payload'] ?? [];
        $doc = (array) (data_get($record, 'message.documentMessage') ?? data_get($record, 'message.documentWithCaptionMessage.message.documentMessage') ?? []);
        $name = trim((string) ($doc['fileName'] ?? $doc['title'] ?? 'file')) ?: 'file';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = strtolower(trim(explode(';', (string) ($doc['mimetype'] ?? ''))[0]));

        $isPdf = $extension === 'pdf' || $mime === 'application/pdf';
        $isText = in_array($extension, self::TEXT_EXTENSIONS, true) || str_starts_with($mime, 'text/')
            || in_array($mime, ['application/json', 'application/xml', 'application/javascript', 'application/x-sh', 'application/sql'], true);
        if (! $isPdf && ! $isText) {
            return ['kind' => 'unsupported', 'name' => $name];
        }

        $media = $this->download($message, $instanceName);
        if ($media === null) {
            return ['kind' => 'unsupported', 'name' => $name];
        }

        if ($isPdf) {
            return ['kind' => 'pdf', 'name' => $name, 'attachment' => Document::fromBase64($media['base64'], 'application/pdf')];
        }

        $content = (string) base64_decode($media['base64'], true);
        if ($content === '' || ! mb_check_encoding($content, 'UTF-8')) {
            // Probably a binary file with a text-like name.
            if ($content === '' || preg_match('/[\x00-\x08\x0E-\x1F]/', $content)) {
                return ['kind' => 'unsupported', 'name' => $name];
            }
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1256, ISO-8859-1');
        }

        return ['kind' => 'text', 'name' => $name, 'text' => self::fenced($name, $extension, $content)];
    }

    /** The file inside a code block; large files keep the beginning and the end (errors are usually last). */
    public static function fenced(string $name, string $extension, string $content): string
    {
        $content = str_replace("\r\n", "\n", $content);
        $note = '';
        if (strlen($content) > self::MAX_TEXT_BYTES) {
            $half = intdiv(self::MAX_TEXT_BYTES, 2);
            $content = mb_strcut($content, 0, $half)."\n\n... [حُذف جزء من منتصف الملف لطوله] ...\n\n".mb_strcut($content, strlen($content) - $half);
            $note = ' (مقتطع: البداية والنهاية فقط)';
        }
        $lang = $extension === 'log' || $extension === 'txt' ? '' : $extension;

        return "📎 الملف {$name}{$note}:\n```{$lang}\n".rtrim($content)."\n```";
    }

    /** @return array{base64: string, mime: string}|null */
    private function download(WhatsAppMessage $message, string $instanceName): ?array
    {
        $record = $message->payload['provider_payload'] ?? [];
        $mimeDefault = match ($message->type) {
            'audio' => 'audio/ogg',
            'document' => 'application/octet-stream',
            default => 'image/jpeg',
        };
        $mime = (string) (data_get($record, 'message.'.$message->type.'Message.mimetype')
            ?: data_get($record, 'message.documentWithCaptionMessage.message.documentMessage.mimetype')
            ?: $mimeDefault);

        // With "webhook base64" enabled in Evolution, the media is already in the payload.
        $base64 = data_get($record, 'message.base64');

        if (! is_string($base64) || $base64 === '') {
            try {
                $response = $this->evolution->clientFor(null, $instanceName)->getBase64FromMediaMessage($instanceName, array_filter([
                    'id' => $message->meta_message_id,
                    'remoteJid' => data_get($record, 'key.remoteJid'),
                    'fromMe' => false,
                    'participant' => data_get($record, 'key.participant'),
                ], fn ($v) => $v !== null));
                $base64 = $response['base64'] ?? null;
                $mime = (string) ($response['mimetype'] ?? $mime);
            } catch (Throwable $e) {
                Log::channel('whatsapp')->warning('AutoResponder: media download failed', ['message_id' => $message->id, 'error' => $e->getMessage()]);

                return null;
            }
        }

        if (! is_string($base64) || $base64 === '' || strlen($base64) * 3 / 4 > self::MAX_BYTES) {
            return null;
        }

        // Strip a "data:...;base64," prefix and codec parameters ("audio/ogg; codecs=opus").
        $base64 = preg_replace('#^data:[^,]+,#', '', $base64) ?? $base64;

        return ['base64' => $base64, 'mime' => trim(explode(';', $mime)[0])];
    }
}
