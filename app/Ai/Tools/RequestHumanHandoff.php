<?php

namespace App\Ai\Tools;

use App\Models\WhatsAppChat;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Hands the private chat to a human: it joins the staff's waiting list. The bot keeps answering other
 * questions until a staff member replies (then the normal staff pause applies).
 */
class RequestHumanHandoff implements Tool
{
    public function __construct(
        private ?WhatsAppChat $chat,
        private int $maxHours,
        private ToolActivity $activity,
        private bool $canAnswerGenerally = false,
    ) {}

    public function name(): string
    {
        return 'request_human_handoff';
    }

    public function description(): Stringable|string
    {
        return 'Transfer the conversation to a human staff member. '.($this->canAnswerGenerally
            ? 'Use only when the user asks for a person or accepts your offer to transfer, or for account/administrative requests. Never use it just because the knowledge base has no answer.'
            : 'Use when the user asks for a person, when no reliable answer was found, or for account/administrative requests.');
    }

    public function handle(Request $request): Stringable|string
    {
        $reason = trim((string) ($request['reason'] ?? '')) ?: 'طلب التحدث مع موظف';
        $this->activity->handoffRequested = true;
        $this->activity->record($this->name(), $reason);

        // $chat is null in the dashboard "test reply" (no real conversation).
        if ($this->chat) {
            $this->chat->requestHandoff($reason, now()->addHours($this->maxHours));
            Log::channel('whatsapp')->info('AutoResponder: handoff requested', ['chat_id' => $this->chat->id, 'reason' => $reason]);
        }

        return 'تم تحويل المحادثة للفريق. أخبر المستخدم بلطف وباختصار أن أحد أعضاء الفريق سيتواصل معه قريباً، ولا تعده بموعد محدد.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reason' => $schema->string()->description('Short reason for the handoff, in Arabic.')->required(),
        ];
    }
}
