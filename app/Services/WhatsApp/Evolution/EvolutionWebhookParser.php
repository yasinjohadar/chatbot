<?php

namespace App\Services\WhatsApp\Evolution;

use App\DTOs\WhatsApp\InboundMessageDTO;
use App\DTOs\WhatsApp\StatusUpdateDTO;
use App\Support\WhatsAppRecipientNormalizer;

class EvolutionWebhookParser
{
    /**
     * @return array{messages: InboundMessageDTO[], statuses: StatusUpdateDTO[]}
     */
    public function parse(array $payload): array
    {
        $messages = [];
        $statuses = [];

        $event = strtolower((string) ($payload['event'] ?? ''));
        $data = $payload['data'] ?? $payload;

        if ($this->isInboundEvent($event, $data)) {
            foreach ($this->extractInboundMessages($data) as $item) {
                $messages[] = $item;
            }
        }

        if ($this->isStatusEvent($event, $data)) {
            foreach ($this->extractStatuses($data, $event) as $item) {
                $statuses[] = $item;
            }
        }

        return compact('messages', 'statuses');
    }

    public function isEvolutionPayload(array $payload): bool
    {
        if (isset($payload['instance']) && isset($payload['event'])) {
            return true;
        }

        $event = strtolower((string) ($payload['event'] ?? ''));

        return str_contains($event, 'messages.')
            || str_contains($event, 'connection.')
            || str_contains($event, 'send_message');
    }

    public function isConnectionUpdate(array $payload): bool
    {
        $event = strtolower((string) ($payload['event'] ?? ''));

        return str_contains($event, 'connection');
    }

    public function extractConnectionState(array $payload): ?string
    {
        $state = data_get($payload, 'data.state')
            ?? data_get($payload, 'data.status')
            ?? data_get($payload, 'state');

        return is_string($state) ? strtolower($state) : null;
    }

    protected function isInboundEvent(string $event, mixed $data): bool
    {
        if (str_contains($event, 'messages.upsert') || str_contains($event, 'messages_upsert')) {
            return true;
        }

        return is_array($data) && (isset($data['key']) || isset($data['messages']));
    }

    protected function isStatusEvent(string $event, mixed $data): bool
    {
        if (str_contains($event, 'messages.update') || str_contains($event, 'messages_update')) {
            return true;
        }

        return is_array($data) && (isset($data['status']) || isset($data['update']));
    }

    /**
     * @return InboundMessageDTO[]
     */
    protected function extractInboundMessages(mixed $data): array
    {
        $items = [];
        $records = [];

        if (is_array($data) && isset($data['messages']) && is_array($data['messages'])) {
            $records = $data['messages'];
        } elseif (is_array($data) && isset($data['key'])) {
            $records = [$data];
        }

        foreach ($records as $record) {
            if (! is_array($record)) {
                continue;
            }

            $key = $record['key'] ?? [];
            $fromMe = (bool) ($key['fromMe'] ?? $record['fromMe'] ?? false);
            $messageId = (string) ($key['id'] ?? $record['id'] ?? '');
            $remoteJid = trim((string) ($key['remoteJid'] ?? $record['remoteJid'] ?? ''));

            // Status broadcasts / newsletters are never conversations.
            if ($messageId === '' || str_ends_with($remoteJid, '@broadcast') || str_ends_with($remoteJid, '@newsletter')) {
                continue;
            }

            $isGroup = WhatsAppRecipientNormalizer::isLikelyGroupRecipient($remoteJid);

            if ($isGroup) {
                // Group: the chat is the group, the sender is the participant.
                $chatJid = $remoteJid;
                $from = $fromMe ? '' : $this->resolveSenderJid($key, $record);
                if (! $fromMe && $from === '') {
                    continue;
                }
            } else {
                // Private chat: the conversation is the other person (also when we sent the message).
                // WhatsApp gives a phone JID and a hidden id (LID), in either order: keep the phone.
                $jids = array_intersect_key($key, array_flip(['remoteJidAlt', 'remoteJid']));
                $phones = array_filter($jids, fn ($jid) => is_string($jid) && WhatsAppRecipientNormalizer::isValidIndividualJid(trim($jid)));
                $chatJid = $this->resolveSenderJid($phones ?: $jids, []);
                $from = $fromMe ? '' : $chatJid;
                if ($chatJid === '') {
                    continue;
                }
            }

            $message = $record['message'] ?? $record;
            // A document sent with a caption is wrapped: documentWithCaptionMessage.message.documentMessage.
            if (is_array($message['documentWithCaptionMessage']['message'] ?? null)) {
                $message = $message['documentWithCaptionMessage']['message'] + $message;
            }
            $context = $this->contextInfo($message) ?: (is_array($record['contextInfo'] ?? null) ? $record['contextInfo'] : []);
            $textBody = (string) (
                data_get($message, 'conversation')
                ?? data_get($message, 'extendedTextMessage.text')
                ?? data_get($message, 'imageMessage.caption')
                ?? data_get($message, 'videoMessage.caption')
                ?? data_get($message, 'documentMessage.caption')
                ?? ''
            );

            $type = 'text';
            $reactionTargetId = null;
            if (isset($message['reactionMessage'])) {
                // An emoji reaction to another message (empty text = reaction removed).
                $type = 'reaction';
                $textBody = (string) data_get($message, 'reactionMessage.text', '');
                $reactionTargetId = (string) data_get($message, 'reactionMessage.key.id', '');
            } elseif (isset($message['imageMessage'])) {
                $type = 'image';
            } elseif (isset($message['videoMessage'])) {
                $type = 'video';
            } elseif (isset($message['audioMessage'])) {
                $type = 'audio';
            } elseif (isset($message['documentMessage'])) {
                $type = 'document';
            } elseif (isset($message['stickerMessage'])) {
                $type = 'sticker';
            } elseif (isset($message['locationMessage'])) {
                $type = 'location';
            }

            $mentioned = array_values(array_filter(
                (array) ($context['mentionedJid'] ?? []),
                fn ($jid) => is_string($jid) && $jid !== '',
            ));

            $items[] = new InboundMessageDTO(
                messageId: $messageId,
                from: $from,
                timestamp: (int) ($record['messageTimestamp'] ?? $record['timestamp'] ?? time()),
                type: $type,
                textBody: $textBody !== '' ? $textBody : null,
                metadata: ['provider_payload' => $record],
                chatJid: $chatJid,
                isGroup: $isGroup,
                senderName: is_string($record['pushName'] ?? null) && $record['pushName'] !== '' ? $record['pushName'] : null,
                fromMe: $fromMe,
                quotedMessageId: is_string($context['stanzaId'] ?? null) && $context['stanzaId'] !== '' ? $context['stanzaId'] : null,
                quotedParticipant: is_string($context['participant'] ?? null) && $context['participant'] !== '' ? $context['participant'] : null,
                mentionedJids: $mentioned,
                reactionTargetId: $reactionTargetId !== '' ? $reactionTargetId : null,
            );
        }

        return $items;
    }

    /**
     * Baileys puts reply/mention data in `contextInfo` of the concrete message type
     * (extendedTextMessage, imageMessage, ...) — or at the record level in some Evolution versions.
     */
    protected function contextInfo(array $message): array
    {
        if (is_array($message['contextInfo'] ?? null)) {
            return $message['contextInfo'];
        }

        foreach ($message as $value) {
            if (is_array($value) && is_array($value['contextInfo'] ?? null)) {
                return $value['contextInfo'];
            }
        }

        return [];
    }

    /**
     * Resolve a replyable sender JID/number from Evolution/Baileys payload fields.
     */
    protected function resolveSenderJid(array $key, array $record): string
    {
        $candidates = [
            $key['remoteJidAlt'] ?? null,
            $key['participant'] ?? null,
            $record['participant'] ?? null,
            data_get($record, 'senderPn'),
            data_get($record, 'sender'),
            $key['remoteJid'] ?? null,
            $record['remoteJid'] ?? null,
            $record['from'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $candidate = trim($candidate);

            if (WhatsAppRecipientNormalizer::isLikelyGroupRecipient($candidate)) {
                continue;
            }

            if (WhatsAppRecipientNormalizer::isValidIndividualJid($candidate)) {
                return $candidate;
            }

            if (! str_contains($candidate, '@')) {
                try {
                    return WhatsAppRecipientNormalizer::normalizeForEvolution($candidate);
                } catch (\Throwable) {
                    continue;
                }
            }

            if (str_ends_with($candidate, '@lid') && preg_match('/^[\w.\-]+@lid$/', $candidate) === 1) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * @return StatusUpdateDTO[]
     */
    protected function extractStatuses(mixed $data, string $event): array
    {
        $items = [];
        $records = is_array($data) && isset($data['messages']) && is_array($data['messages'])
            ? $data['messages']
            : (is_array($data) ? [$data] : []);

        foreach ($records as $record) {
            if (! is_array($record)) {
                continue;
            }

            $key = $record['key'] ?? [];
            // Evolution 2.x status updates are flat: keyId is the WhatsApp message id.
            $messageId = (string) ($key['id'] ?? $record['keyId'] ?? $record['id'] ?? '');
            $status = strtolower((string) (
                data_get($record, 'update.status')
                ?? data_get($record, 'status')
                ?? str_replace('messages.', '', $event)
            ));

            if ($messageId === '' || $status === '') {
                continue;
            }

            $statusMap = [
                'server_ack' => 'sent',
                'delivery_ack' => 'delivered',
                'read' => 'read',
                'played' => 'read',
                'error' => 'failed',
            ];
            $normalized = $statusMap[$status] ?? $status;

            $items[] = new StatusUpdateDTO(
                messageId: $messageId,
                status: $normalized,
                timestamp: (int) ($record['timestamp'] ?? time()),
                recipientId: (string) ($key['remoteJid'] ?? $record['remoteJid'] ?? 'unknown'),
                conversation: null,
                pricing: null
            );
        }

        return $items;
    }
}
