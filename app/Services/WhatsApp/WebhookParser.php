<?php

namespace App\Services\WhatsApp;

use App\DTOs\WhatsApp\InboundMessageDTO;
use App\DTOs\WhatsApp\StatusUpdateDTO;
use App\Services\WhatsApp\Evolution\EvolutionWebhookParser;
use Illuminate\Support\Facades\Log;

/**
 * Evolution-only webhook payload parser.
 *
 * A small generic fallback parser is kept for non-standard Evolution
 * payload shapes (e.g. manual webhook tests), but Meta Cloud API parsing
 * has been removed since this application only supports Evolution API.
 */
class WebhookParser
{
    public function __construct(
        private EvolutionWebhookParser $evolutionParser
    ) {}

    /**
     * Parse webhook payload and extract messages and statuses
     *
     * @return array{messages: InboundMessageDTO[], statuses: StatusUpdateDTO[]}
     */
    public function parse(array $payload): array
    {
        $messages = [];
        $statuses = [];

        try {
            if ($this->evolutionParser->isEvolutionPayload($payload)) {
                $evolutionParsed = $this->evolutionParser->parse($payload);
                $messages = $evolutionParsed['messages'];
                $statuses = $evolutionParsed['statuses'];
            }

            if (empty($messages) && empty($statuses)) {
                $this->parseFallbackPayload($payload, $messages, $statuses);
            }
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Error parsing webhook payload', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);
        }

        return [
            'messages' => $messages,
            'statuses' => $statuses,
        ];
    }

    /**
     * Generic fallback parser for loosely-structured payloads that don't
     * match the standard Evolution/Baileys shape (defensive compatibility).
     */
    protected function parseFallbackPayload(array $payload, array &$messages, array &$statuses): void
    {
        $rootEvent = strtolower((string) ($payload['event'] ?? $payload['type'] ?? ''));
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        $inboundEventNames = ['message_received', 'message_upsert', 'messages.upsert', 'inbound', 'message'];
        $statusEventNames = ['message_status', 'message_status_update', 'status', 'message_sent', 'message_delivered', 'message_read', 'message_failed'];

        if (in_array($rootEvent, $inboundEventNames, true) || isset($data['from']) || isset($data['sender'])) {
            $messageId = (string) ($data['message_id'] ?? $data['id'] ?? $data['key']['id'] ?? '');
            $from = (string) ($data['from'] ?? $data['sender'] ?? $data['key']['remoteJid'] ?? '');
            $timestamp = (int) ($data['timestamp'] ?? $data['messageTimestamp'] ?? time());
            $type = (string) ($data['type'] ?? 'text');
            $textBody = (string) ($data['text'] ?? $data['body'] ?? $data['message']['conversation'] ?? '');

            if ($messageId !== '' && $from !== '') {
                $messages[] = new InboundMessageDTO(
                    messageId: $messageId,
                    from: $from,
                    timestamp: $timestamp,
                    type: $type,
                    textBody: $textBody !== '' ? $textBody : null,
                    metadata: ['provider_payload' => $payload]
                );
            }
        }

        $rawStatus = (string) ($data['status'] ?? $payload['status'] ?? '');
        if (in_array($rootEvent, $statusEventNames, true) || $rawStatus !== '') {
            $messageId = (string) ($data['message_id'] ?? $data['id'] ?? $payload['message_id'] ?? '');
            $recipientId = (string) ($data['to'] ?? $data['recipient_id'] ?? $payload['to'] ?? 'unknown');
            $timestamp = (int) ($data['timestamp'] ?? $payload['timestamp'] ?? time());
            $status = $rawStatus !== '' ? strtolower($rawStatus) : strtolower($rootEvent);

            if ($messageId !== '' && $status !== '') {
                $statuses[] = new StatusUpdateDTO(
                    messageId: $messageId,
                    status: $status,
                    timestamp: $timestamp,
                    recipientId: $recipientId,
                    conversation: null,
                    pricing: null
                );
            }
        }
    }
}
