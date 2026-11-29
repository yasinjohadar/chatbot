<?php

namespace App\Jobs;

use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessWhatsAppAutoReplyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 10;

    public int $timeout = 120;

    /**
     * @param  string  $conversationKey  see WhatsAppAutoReplyService::conversationKey()
     */
    public function __construct(
        public string $conversationKey,
    ) {
        // Not a typed property: Queueable already declares an untyped $queue (fatal on PHP 8.3).
        $this->onQueue('whatsapp');
    }

    public function handle(WhatsAppAutoReplyService $autoReplyService): void
    {
        // Newer messages arrived: wait for the debounce window to close.
        if ($autoReplyService->shouldDeferAutoReply($this->conversationKey)) {
            $this->release(max(1, $autoReplyService->secondsUntilAutoReplyReady($this->conversationKey)));

            return;
        }

        $autoReplyService->processConversation($this->conversationKey);
    }
}
