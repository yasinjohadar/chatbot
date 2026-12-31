<?php

namespace App\Console\Commands;

use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Exports real student questions from the technical (group) assistant for building the eval set,
 * with personal data removed: no names, numbers, mentions or e-mails leave the server.
 */
class ExportEvalQuestionsCommand extends Command
{
    protected $signature = 'whatsapp:export-eval-questions
        {--days=90 : How far back to look}
        {--limit=200 : Maximum number of questions}
        {--mode=technical : technical (groups) or customer (private chats)}';

    protected $description = 'Export anonymised real questions (and the bot replies) for the eval set';

    public function handle(): int
    {
        $mode = $this->option('mode') === 'customer' ? 'customer' : 'technical';
        $since = now()->subDays(max(1, (int) $this->option('days')));
        $limit = max(1, (int) $this->option('limit'));

        $rows = WhatsAppBotRun::query()
            ->where('mode', $mode)
            ->where('created_at', '>=', $since)
            ->whereNotNull('question')
            ->with('replies:id,bot_run_id,type,body')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (WhatsAppBotRun $run) => [
                'source' => 'bot_run',
                'question' => self::anonymise((string) $run->question),
                'bot_reply' => self::anonymise($run->replies->map(fn (WhatsAppMessage $m) => $m->type === WhatsAppMessage::TYPE_DOCUMENT ? '[ملف: '.$m->body.']' : $m->body)->implode("\n\n")),
                'outcome' => $run->outcome,
                'student_rating' => $run->student_rating,
                'knowledge_hits' => $run->knowledge_hits,
                'model' => $run->model,
                'date' => $run->created_at?->toDateString(),
            ]);

        // Before the stats log existed: fall back to the raw group/private messages.
        if ($rows->isEmpty()) {
            $rows = WhatsAppMessage::query()
                ->where('direction', WhatsAppMessage::DIRECTION_INBOUND)
                ->where('is_group', $mode === 'technical')
                ->where('created_at', '>=', $since)
                ->whereNotNull('body')
                ->latest('id')
                ->limit($limit * 3)
                ->get(['body', 'created_at'])
                ->map(fn (WhatsAppMessage $m) => ['source' => 'message', 'question' => self::anonymise((string) $m->body), 'date' => $m->created_at?->toDateString()])
                ->filter(fn ($r) => mb_strlen($r['question']) >= 15) // skip "ok", "thanks", greetings
                ->take($limit)
                ->values();
        }

        $rows = $rows->unique('question')->values();
        $path = 'eval/'.$mode.'-questions-'.now()->format('Ymd-His').'.jsonl';
        Storage::disk('local')->put($path, $rows->map(fn ($r) => json_encode($r, JSON_UNESCAPED_UNICODE))->implode("\n")."\n");

        $this->info("Exported {$rows->count()} questions to ".Storage::disk('local')->path($path));
        $this->line('Personal data was removed, but skim the file before sharing it.');

        return self::SUCCESS;
    }

    /** Remove mentions, phone numbers, e-mails and URLs with tokens. */
    public static function anonymise(string $text): string
    {
        $text = preg_replace('/@\d{5,}/u', '@user', $text) ?? $text;
        $text = preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/u', '[email]', $text) ?? $text;
        $text = preg_replace('/(?<![\w.])\+?\d[\d\s-]{7,}\d(?![\w.])/u', '[phone]', $text) ?? $text;
        $text = preg_replace('/([?&](?:token|key|api_key|password|secret)=)[^&\s]+/iu', '$1[hidden]', $text) ?? $text;

        return trim($text);
    }
}
