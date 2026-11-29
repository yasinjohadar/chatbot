<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\Evolution\EvolutionService;
use Illuminate\Support\Facades\Log;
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

    /** @return array{base64: string, mime: string}|null */
    private function download(WhatsAppMessage $message, string $instanceName): ?array
    {
        $record = $message->payload['provider_payload'] ?? [];
        $mimeDefault = $message->type === 'audio' ? 'audio/ogg' : 'image/jpeg';
        $mime = (string) (data_get($record, 'message.'.$message->type.'Message.mimetype') ?: $mimeDefault);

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
