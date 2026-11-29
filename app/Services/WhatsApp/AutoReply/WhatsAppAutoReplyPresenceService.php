<?php

namespace App\Services\WhatsApp\AutoReply;

use App\Services\WhatsApp\Evolution\EvolutionService;
use Illuminate\Support\Facades\Log;

class WhatsAppAutoReplyPresenceService
{
    public function __construct(
        private EvolutionService $evolution,
    ) {}

    public function sendComposing(string $instanceName, string $recipient, int $delayMs): void
    {
        if ($instanceName === '' || $recipient === '') {
            return;
        }

        try {
            // clientFor() honours per-instance credentials (EvolutionInstance::hasCustomCredentials).
            $this->evolution->clientFor(null, $instanceName)->sendChatPresence($instanceName, $recipient, 'composing', $delayMs);
        } catch (\Throwable $e) {
            Log::channel('whatsapp')->warning('AutoReply: typing presence failed', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
