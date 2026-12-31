<?php

namespace App\Jobs;

use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWhatsAppAutoReplyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Waiting (debounce, cooldown, another worker) is not a failure: only exceptions count, until retryUntil(). */
    public int $maxExceptions = 4;

    public int $backoff = 10;

    /** Below Horizon's supervisor timeout (180s) and the queue's retry_after (200s). */
    public int $timeout = 170;

    /**
     * @param  string  $conversationKey  see WhatsAppAutoReplyService::conversationKey()
     */
    public function __construct(
        public string $conversationKey,
    ) {
        // Not a typed property: Queueable already declares an untyped $queue (fatal on PHP 8.3).
        $this->onQueue('whatsapp');
    }

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addMinutes(20);
    }

    public function handle(WhatsAppAutoReplyService $autoReplyService): void
    {
        // Newer messages arrived: wait for the debounce window to close.
        if ($autoReplyService->shouldDeferAutoReply($this->conversationKey)) {
            $this->release(max(1, $autoReplyService->secondsUntilAutoReplyReady($this->conversationKey)));

            return;
        }

        if (! $autoReplyService->processConversation($this->conversationKey)) {
            $this->release(max(5, $autoReplyService->secondsUntilAutoReplyReady($this->conversationKey)));
        }
    }

    public function failed(?\Throwable $e): void
    {
        Log::channel('whatsapp')->error('AutoReply: gave up on a conversation', [
            'conversation' => $this->conversationKey,
            'error' => $e?->getMessage(),
        ]);
    }
}
