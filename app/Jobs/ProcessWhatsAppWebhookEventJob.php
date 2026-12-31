<?php

namespace App\Jobs;

use App\DTOs\WhatsApp\InboundMessageDTO;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoResponder\BotIdentity;
use App\Services\WhatsApp\AutoResponder\ContactIdentity;
use App\Services\WhatsApp\AutoResponder\ReplyRatingService;
use App\Services\WhatsApp\AutoResponder\SentMessageRegistry;
use App\Services\WhatsApp\WebhookParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWhatsAppWebhookEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(
        public WhatsAppWebhookEvent $webhookEvent
    ) {
        // Not a typed property: Queueable already declares an untyped $queue (fatal on PHP 8.3).
        $this->onQueue('whatsapp');
    }

    /**
     * Execute the job.
     */
    public function handle(WebhookParser $parser, WhatsAppAutoReplyService $autoReplyService): void
    {
        try {
            $payload = $this->webhookEvent->payload;
            $identity = app(ContactIdentity::class);
            $identity->learnFromPayload((array) $payload);
            $parsed = $parser->parse($payload);

            // Process inbound messages
            foreach ($parsed['messages'] as $messageDTO) {
                if (! $messageDTO->isGroup) {
                    $messageDTO->from = $identity->resolve($messageDTO->from);
                    $messageDTO->chatJid = $identity->resolve($messageDTO->chatJid);
                }
                $this->processInboundMessage($messageDTO, $autoReplyService);
            }

            // Process status updates
            foreach ($parsed['statuses'] as $statusDTO) {
                $this->processStatusUpdate($statusDTO);
            }

            // Mark event as processed
            $this->webhookEvent->markAsProcessed();

            Log::channel('whatsapp')->info('Webhook event processed successfully', [
                'event_id' => $this->webhookEvent->id,
                'messages_count' => count($parsed['messages']),
                'statuses_count' => count($parsed['statuses']),
            ]);
        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Error processing webhook event', [
                'event_id' => $this->webhookEvent->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Process inbound message
     */
    protected function processInboundMessage(InboundMessageDTO $messageDTO, WhatsAppAutoReplyService $autoReplyService): void
    {
        $instanceName = (string) ($this->webhookEvent->payload['instance'] ?? '');

        // Reactions are ratings, never messages: not stored, never answered.
        if ($messageDTO->type === 'reaction') {
            if (! $messageDTO->fromMe) {
                app(ReplyRatingService::class)->fromReaction($messageDTO);
            }

            return;
        }

        if ($messageDTO->fromMe) {
            $this->processOwnMessage($messageDTO, $instanceName);

            return;
        }

        // Find or create contact (the person who wrote, also inside groups)
        $contact = WhatsAppContact::findOrCreateByWaId($messageDTO->from, $messageDTO->senderName);
        if ($messageDTO->senderName && ! $contact->name) {
            $contact->update(['name' => $messageDTO->senderName]);
        }
        $contact->updateLastSeen();

        $chat = WhatsAppChat::forJid($instanceName, $messageDTO->chatJid, $messageDTO->isGroup, $messageDTO->isGroup ? null : $messageDTO->senderName);
        $payload = $messageDTO->metadata ?? [];
        $record = is_array($payload['provider_payload'] ?? null) ? $payload['provider_payload'] : [];
        $key = is_array($record['key'] ?? null) ? $record['key'] : [];
        $remoteJid = (string) ($key['remoteJid'] ?? '');
        $remoteJidAlt = (string) ($key['remoteJidAlt'] ?? '');

        if ($instanceName !== '') {
            $payload['evolution_instance_name'] = $instanceName;
        }
        $instanceUuid = (string) (data_get($record, 'instanceId') ?? data_get($this->webhookEvent->payload, 'data.instanceId') ?? '');
        if ($instanceUuid !== '') {
            $payload['evolution_instance_uuid'] = $instanceUuid;
        }
        if ($remoteJid !== '') {
            $payload['evolution_remote_jid'] = $remoteJid;
        }
        if ($remoteJidAlt !== '') {
            $payload['evolution_remote_jid_alt'] = $remoteJidAlt;
        }
        $payload['evolution_reply_jid'] = $messageDTO->chatJid;
        $payload['mentioned_jids'] = $messageDTO->mentionedJids;
        $payload['quoted_participant'] = $messageDTO->quotedParticipant;

        // Avoid duplicate inbound record creation on webhook retries
        $message = WhatsAppMessage::firstOrCreate(
            [
                'direction' => WhatsAppMessage::DIRECTION_INBOUND,
                'meta_message_id' => $messageDTO->messageId,
            ],
            [
                'contact_id' => $contact->id,
                'chat_id' => $chat->id,
                'is_group' => $messageDTO->isGroup,
                'sender_jid' => $messageDTO->from,
                'sender_name' => $messageDTO->senderName,
                'quoted_message_id' => $messageDTO->quotedMessageId,
                'source' => WhatsAppMessage::SOURCE_CONTACT,
                'type' => $messageDTO->type,
                'body' => $messageDTO->textBody,
                'status' => WhatsAppMessage::STATUS_DELIVERED,
                'payload' => $payload,
            ]
        );

        if (! $message->wasRecentlyCreated) {
            return;
        }

        $chat->update(['last_message_at' => now()]);

        try {
            $autoReplyService->scheduleForReply($message);
        } catch (\Throwable $e) {
            Log::channel('whatsapp')->error('AutoReply: schedule failed after inbound', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }

        Log::channel('whatsapp')->info('Inbound message processed', [
            'message_id' => $message->id,
            'meta_message_id' => $messageDTO->messageId,
            'from' => $messageDTO->from,
        ]);
    }

    /**
     * A message sent from our own number: an echo of an API send, or staff typing on the phone.
     */
    protected function processOwnMessage(InboundMessageDTO $dto, string $instanceName): void
    {
        $record = $dto->metadata['provider_payload'] ?? [];

        // In groups the participant of our own messages is our LID: remember it for mention detection.
        if ($dto->isGroup) {
            app(BotIdentity::class)->learnLid($instanceName, data_get($record, 'key.participant') ?? data_get($record, 'participant'));
        }

        $registry = app(SentMessageRegistry::class);
        if ($registry->wasSentByApi($dto->messageId) || $dto->chatJid === '') {
            return;
        }

        $chat = WhatsAppChat::forJid($instanceName, $dto->chatJid, $dto->isGroup);
        $contact = WhatsAppContact::findOrCreateByWaId($dto->chatJid);

        $message = WhatsAppMessage::firstOrCreate(
            ['direction' => WhatsAppMessage::DIRECTION_OUTBOUND, 'meta_message_id' => $dto->messageId],
            [
                'contact_id' => $contact->id,
                'chat_id' => $chat->id,
                'is_group' => $dto->isGroup,
                // Tentative: DetectStaffInterventionJob confirms (or deletes the row if it was our own API send).
                'source' => WhatsAppMessage::SOURCE_PHONE,
                'type' => $dto->type,
                'body' => $dto->textBody,
                'status' => WhatsAppMessage::STATUS_SENT,
                'payload' => ['evolution_instance_name' => $instanceName],
            ],
        );

        if ($message->wasRecentlyCreated) {
            app(ContactIdentity::class)->learnFromEarlierReceipt($instanceName, $dto->messageId);
            DetectStaffInterventionJob::dispatch($message->id)->delay(now()->addSeconds(DetectStaffInterventionJob::GRACE_SECONDS));
        }
    }

    /**
     * Process status update
     */
    protected function processStatusUpdate($statusDTO): void
    {
        // Find message by meta_message_id
        $message = WhatsAppMessage::byMetaMessageId($statusDTO->messageId)->first();

        if (! $message) {
            Log::channel('whatsapp')->warning('Status update received for unknown message', [
                'meta_message_id' => $statusDTO->messageId,
            ]);

            return;
        }

        // Map status from Meta API to our status enum
        $statusMap = [
            'sent' => WhatsAppMessage::STATUS_SENT,
            'delivered' => WhatsAppMessage::STATUS_DELIVERED,
            'read' => WhatsAppMessage::STATUS_READ,
            'failed' => WhatsAppMessage::STATUS_FAILED,
            'message_sent' => WhatsAppMessage::STATUS_SENT,
            'message_delivered' => WhatsAppMessage::STATUS_DELIVERED,
            'message_read' => WhatsAppMessage::STATUS_READ,
            'message_failed' => WhatsAppMessage::STATUS_FAILED,
        ];

        $newStatus = $statusMap[strtolower($statusDTO->status)] ?? WhatsAppMessage::STATUS_SENT;

        // Receipts can arrive out of order: never go back from "read" to "delivered".
        $rank = [WhatsAppMessage::STATUS_SENT => 1, WhatsAppMessage::STATUS_FAILED => 2, WhatsAppMessage::STATUS_DELIVERED => 3, WhatsAppMessage::STATUS_READ => 4];
        if (($rank[$newStatus] ?? 0) < ($rank[$message->status] ?? 0)) {
            return;
        }

        // Update message status
        $updateData = ['status' => $newStatus];

        // Store conversation and pricing data if available
        if ($statusDTO->conversation || $statusDTO->pricing) {
            $payload = $message->payload ?? [];
            if ($statusDTO->conversation) {
                $payload['conversation'] = $statusDTO->conversation;
            }
            if ($statusDTO->pricing) {
                $payload['pricing'] = $statusDTO->pricing;
            }
            $updateData['payload'] = $payload;
        }

        $message->update($updateData);

        Log::channel('whatsapp')->info('Message status updated', [
            'message_id' => $message->id,
            'meta_message_id' => $statusDTO->messageId,
            'status' => $newStatus,
        ]);
    }
}
