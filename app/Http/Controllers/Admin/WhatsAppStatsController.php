<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Bot stats: where the bot fails students, what it costs per model, and how much it works.
 */
class WhatsAppStatsController extends Controller
{
    private const PERIODS = ['today' => 0, '7d' => 7, '30d' => 30, '90d' => 90];

    private const REASONS = ['rated_down', 'failed', 'handoff', 'no_knowledge'];

    public function index(Request $request): Response
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : '7d';
        $reason = in_array($request->query('reason'), self::REASONS, true) ? $request->query('reason') : null;
        $from = self::PERIODS[$period] === 0 ? now()->startOfDay() : now()->subDays(self::PERIODS[$period]);

        return Inertia::render('WhatsApp/Stats', [
            'period' => $period,
            'reason' => $reason,
            'failures' => $this->failures($from, $reason),
            'models' => $this->models($from),
            'workload' => $this->workload($from),
        ]);
    }

    /** Section 1: where the bot fails. */
    private function failures(Carbon $from, ?string $reason): array
    {
        $runs = WhatsAppBotRun::query()->where('created_at', '>=', $from);

        $totals = (clone $runs)->selectRaw("
            COUNT(*) AS total,
            SUM(outcome = 'answered') AS answered,
            SUM(outcome = 'failed') AS failed,
            SUM(outcome = 'handoff') AS handoff,
            SUM(outcome = 'answered' AND knowledge_hits = 0) AS no_knowledge,
            SUM(student_rating = 'up') AS rated_up,
            SUM(student_rating = 'down') AS rated_down,
            SUM(approved_answer_ids IS NOT NULL) AS used_approved
        ")->first();

        $total = (int) $totals->total;

        $rows = (clone $runs)->notWellAnswered($reason)->latest('id')->limit(50)
            ->get(['id', 'chat_id', 'mode', 'is_group', 'question', 'provider', 'model', 'outcome', 'knowledge_hits', 'student_rating', 'error', 'created_at'])
            ->map(fn (WhatsAppBotRun $run) => [
                'id' => $run->id,
                'chat_id' => $run->chat_id,
                'is_group' => $run->is_group,
                'question' => (string) $run->question,
                'model' => $run->model,
                'reason' => $run->attentionReason(),
                'rating' => $run->student_rating,
                'error' => $run->error,
                'created_at' => $run->created_at?->toIso8601String(),
            ]);

        return [
            'total' => $total,
            'answered' => (int) $totals->answered,
            'failed' => (int) $totals->failed,
            'handoff' => (int) $totals->handoff,
            'no_knowledge' => (int) $totals->no_knowledge,
            'rated_up' => (int) $totals->rated_up,
            'rated_down' => (int) $totals->rated_down,
            'satisfaction' => (int) $totals->rated_up + (int) $totals->rated_down > 0
                ? round((int) $totals->rated_up / ((int) $totals->rated_up + (int) $totals->rated_down) * 100, 1)
                : null,
            'used_approved' => (int) $totals->used_approved,
            // "Good" = answered with something found in the knowledge base.
            'success_rate' => $total > 0 ? round(((int) $totals->answered - (int) $totals->no_knowledge) / $total * 100, 1) : null,
            'rows' => $rows,
        ];
    }

    /** Section 2: cost and performance per model. */
    private function models(Carbon $from): array
    {
        $rows = WhatsAppBotRun::query()
            ->where('created_at', '>=', $from)
            ->groupBy('provider', 'model')
            ->selectRaw("
                provider, model,
                COUNT(*) AS runs,
                SUM(outcome = 'answered') AS answered,
                AVG(duration_ms) AS avg_ms,
                AVG(input_tokens) AS avg_input,
                AVG(output_tokens) AS avg_output,
                AVG(reasoning_tokens) AS avg_reasoning,
                SUM(input_tokens + output_tokens + cache_read_tokens + cache_write_tokens) AS tokens,
                SUM(cost_usd) AS cost,
                SUM(cost_usd IS NULL) AS unpriced
            ")
            ->orderByDesc('runs')
            ->get()
            ->map(fn ($r) => [
                'provider' => $r->provider,
                'model' => $r->model,
                'runs' => (int) $r->runs,
                'success_rate' => $r->runs > 0 ? round($r->answered / $r->runs * 100, 1) : null,
                'avg_ms' => (int) round((float) $r->avg_ms),
                'avg_input' => (int) round((float) $r->avg_input),
                'avg_output' => (int) round((float) $r->avg_output),
                'avg_reasoning' => (int) round((float) $r->avg_reasoning),
                'tokens' => (int) $r->tokens,
                'cost' => $r->cost === null ? null : round((float) $r->cost, 4),
                'avg_cost' => $r->cost === null || $r->runs - $r->unpriced <= 0 ? null : round((float) $r->cost / ($r->runs - $r->unpriced), 5),
                'unpriced' => (int) $r->unpriced,
            ])
            ->values();

        $runs = $rows->sum('runs');
        $priced = $runs - $rows->sum('unpriced');

        return [
            'rows' => $rows,
            'total_cost' => round((float) $rows->sum(fn ($r) => $r['cost'] ?? 0), 4),
            'avg_cost' => $priced > 0 ? round($rows->sum(fn ($r) => $r['cost'] ?? 0) / $priced, 5) : null,
            'avg_ms' => $runs > 0 ? (int) round($rows->sum(fn ($r) => $r['avg_ms'] * $r['runs']) / $runs) : null,
            'tokens' => (int) $rows->sum('tokens'),
            'unpriced' => (int) $rows->sum('unpriced'),
        ];
    }

    /** Section 3: workload, from the message log (works for history before the stats existed). */
    private function workload(Carbon $from): array
    {
        $messages = WhatsAppMessage::query()->where('created_at', '>=', $from);

        $counts = (clone $messages)->selectRaw('
            SUM(direction = ?) AS inbound,
            SUM(direction = ? AND source = ?) AS bot,
            SUM(direction = ? AND source IN (?, ?)) AS staff,
            SUM(direction = ? AND is_group = 1) AS inbound_groups
        ', [
            WhatsAppMessage::DIRECTION_INBOUND,
            WhatsAppMessage::DIRECTION_OUTBOUND, WhatsAppMessage::SOURCE_BOT,
            WhatsAppMessage::DIRECTION_OUTBOUND, WhatsAppMessage::SOURCE_PHONE, WhatsAppMessage::SOURCE_STAFF,
            WhatsAppMessage::DIRECTION_INBOUND,
        ])->first();

        $byHour = array_fill(0, 24, 0);
        (clone $messages)->where('direction', WhatsAppMessage::DIRECTION_INBOUND)
            ->select('created_at')
            ->orderBy('id')
            ->lazyById(2000)
            ->each(function ($m) use (&$byHour) {
                // Hours in the app timezone (portable: no DB timezone tables needed).
                $byHour[(int) $m->created_at->timezone(config('app.timezone'))->format('G')]++;
            });

        $inbound = (int) $counts->inbound;

        return [
            'inbound' => $inbound,
            'bot_replies' => (int) $counts->bot,
            'staff_replies' => (int) $counts->staff,
            'inbound_groups' => (int) $counts->inbound_groups,
            'inbound_private' => $inbound - (int) $counts->inbound_groups,
            'awaiting_human' => WhatsAppChat::awaitingHuman()->count(),
            'handoffs' => WhatsAppChat::query()->where('handoff_requested_at', '>=', $from)->count(),
            'by_hour' => $byHour,
        ];
    }
}
