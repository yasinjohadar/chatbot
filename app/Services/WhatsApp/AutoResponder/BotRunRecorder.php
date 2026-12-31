<?php

namespace App\Services\WhatsApp\AutoResponder;

use App\Models\BotApprovedAnswer;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use App\Services\Ai\ModelPricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Logs one real bot reply for the stats page. Never throws: a logging problem must not
 * stop the answer from reaching the student.
 */
class BotRunRecorder
{
    public function __construct(private ModelPricing $pricing) {}

    public function record(WhatsAppChat $chat, ?WhatsAppMessage $message, string $mode, string $question, AssistantReply $reply): ?WhatsAppBotRun
    {
        try {
            $usage = $reply->usage;

            // Usage counts only real replies (not dashboard test replies).
            if ($reply->activity->approvedAnswerIds !== []) {
                BotApprovedAnswer::query()->whereIn('id', $reply->activity->approvedAnswerIds)->update([
                    'usage_count' => DB::raw('usage_count + 1'),
                    'last_used_at' => now(),
                ]);
            }

            return WhatsAppBotRun::create([
                'chat_id' => $chat->id,
                'message_id' => $message?->id,
                'mode' => $mode,
                'is_group' => $chat->is_group,
                'question' => mb_substr($question, 0, 5000),
                'provider' => $reply->provider,
                'model' => $reply->model,
                'outcome' => match (true) {
                    $reply->handoffRequested() => WhatsAppBotRun::OUTCOME_HANDOFF,
                    $reply->text === null => WhatsAppBotRun::OUTCOME_FAILED,
                    default => WhatsAppBotRun::OUTCOME_ANSWERED,
                },
                'knowledge_hits' => $reply->activity->knowledgeHits,
                // Only our Tavily/Brave tools are visible here; the provider's built-in search is not reported back.
                'web_used' => collect($reply->activity->calls)->contains(fn ($c) => in_array($c['tool'], ['search_web', 'fetch_page'], true)),
                'tools' => array_values(array_unique(array_column($reply->activity->calls, 'tool'))),
                'duration_ms' => $reply->durationMs,
                'input_tokens' => $usage?->promptTokens ?? 0,
                'output_tokens' => $usage?->completionTokens ?? 0,
                'cache_read_tokens' => $usage?->cacheReadInputTokens ?? 0,
                'cache_write_tokens' => $usage?->cacheWriteInputTokens ?? 0,
                'reasoning_tokens' => $usage?->reasoningTokens ?? 0,
                'cost_usd' => $reply->provider && $reply->model ? $this->pricing->cost($reply->provider, $reply->model, $usage) : null,
                'error' => $reply->error ? mb_substr($reply->error, 0, 2000) : null,
                'approved_answer_ids' => $reply->activity->approvedAnswerIds ?: null,
            ]);
        } catch (Throwable $e) {
            Log::channel('whatsapp')->warning('AutoReply: could not record bot run', ['chat_id' => $chat->id, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
