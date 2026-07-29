<?php

namespace App\Services\WhatsApp\AutoReply;

use App\Ai\Support\AiConfiguration;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Laravel\Ai\agent;

class WhatsAppAutoReplyAiGenerator
{
    public function __construct(
        private WhatsAppAutoReplyPromptBuilder $promptBuilder,
    ) {}

    /**
     * @param  string[]  $incomingMessages
     */
    public function generate(array $settings, array $incomingMessages): ?string
    {
        $messages = $this->promptBuilder->buildChatMessages($settings, $incomingMessages);
        $instructions = $messages[0]['content'] ?? '';
        $userPrompt = $messages[1]['content'] ?? '';

        try {
            $response = agent(instructions: $instructions)->prompt(
                $userPrompt,
                provider: AiConfiguration::textProvider(),
                model: AiConfiguration::textModel('chat'),
                timeout: min(60, AiConfiguration::timeout()),
            );

            $content = trim((string) $response);

            if ($content === '') {
                Log::channel('whatsapp')->warning('WhatsApp AI auto-reply: empty response from model');

                return null;
            }

            return $content;
        } catch (Throwable $e) {
            Log::channel('whatsapp')->error('WhatsApp AI auto-reply failed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Preview without side effects — returns reply and chunks.
     *
     * @return array{reply: string, chunks: string[]}
     */
    public function preview(array $settings, string $question, WhatsAppAutoReplyHumanizer $humanizer): array
    {
        $reply = $this->generate($settings, [$question]);
        if ($reply === null || trim($reply) === '') {
            $reply = $settings['auto_reply_message'] ?? 'شكراً لك، تم استلام رسالتك. سنرد عليك قريباً.';
        }

        $chunks = $humanizer->splitIntoChunks(
            $reply,
            (int) ($settings['auto_reply_chunk_max_chars'] ?? 350),
            (int) ($settings['auto_reply_max_chunks'] ?? 3),
        );

        return ['reply' => $reply, 'chunks' => $chunks];
    }
}
