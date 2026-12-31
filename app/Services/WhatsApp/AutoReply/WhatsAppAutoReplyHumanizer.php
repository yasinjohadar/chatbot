<?php

namespace App\Services\WhatsApp\AutoReply;

class WhatsAppAutoReplyHumanizer
{
    public function randomInitialDelaySeconds(int $min, int $max): int
    {
        $min = max(0, $min);
        $max = max($min, $max);

        return random_int($min, $max);
    }

    public function typingDelayMs(int $typingDurationSeconds): int
    {
        return max(1000, $typingDurationSeconds * 1000);
    }
}
