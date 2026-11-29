<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Ai\Tools\ToolActivity;

final class AssistantReply
{
    public function __construct(
        public ?string $text,
        public ToolActivity $activity,
        public string $webMode,
        public ?string $error = null,
    ) {}

    public function handoffRequested(): bool
    {
        return $this->activity->handoffRequested;
    }

    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'tools' => $this->activity->calls,
            'sources' => $this->activity->sources(),
            'handoff' => $this->handoffRequested(),
            'web_mode' => $this->webMode,
            'error' => $this->error,
        ];
    }
}
