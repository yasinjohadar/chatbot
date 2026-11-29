<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * The WhatsApp assistant (customer service in private chats, technical helper in groups).
 * Built per reply by App\Services\WhatsApp\AutoResponder\AssistantRunner with the mode's tools and history.
 */
class WhatsAppAssistant implements Agent, Conversational, HasTools
{
    use Promptable;

    /**
     * @param  iterable  $tools  Tool / ProviderTool instances
     * @param  Message[]  $history  Previous turns of this conversation
     */
    public function __construct(
        private string $instructions,
        private iterable $tools = [],
        private array $history = [],
    ) {}

    public function instructions(): Stringable|string
    {
        return $this->instructions;
    }

    public function tools(): iterable
    {
        return $this->tools;
    }

    public function messages(): iterable
    {
        return $this->history;
    }
}
