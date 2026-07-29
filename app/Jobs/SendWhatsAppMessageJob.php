<?php

namespace App\Jobs;

use App\Exceptions\WhatsAppApiException;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppOutboundSendService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(
        public WhatsAppMessage $message,
        public array $messageData = []
    ) {}

    /**
     * Execute the job.
     */
    public function handle(WhatsAppOutboundSendService $outboundSendService): void
    {
        try {
            $outboundSendService->send($this->message, $this->messageData);

            Log::channel('whatsapp')->info('WhatsApp message sent via job', [
                'message_id' => $this->message->id,
                'to' => $this->message->contact->wa_id ?? null,
            ]);
        } catch (WhatsAppApiException $e) {
            $this->message->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error' => [
                    'message' => $e->getMessage(),
                    'code' => $e->getCode(),
                    'details' => $e->getDetails(),
                ],
            ]);

            Log::channel('whatsapp')->error('Failed to send WhatsApp message', [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
                'details' => $e->getDetails(),
            ]);

            throw $e;
        } catch (\Exception $e) {
            $this->message->update([
                'status' => WhatsAppMessage::STATUS_FAILED,
                'error' => [
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ],
            ]);

            Log::channel('whatsapp')->error('Exception sending WhatsApp message', [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
