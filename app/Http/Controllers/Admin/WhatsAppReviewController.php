<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotApprovedAnswer;
use App\Models\BotKnowledgeSource;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppMessage;
use App\Services\BotKnowledge\ApprovedAnswerRetriever;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff review of bot replies that need attention (student 👎, failed, handed off, answered
 * without knowledge). A correction becomes an approved answer the bot follows next time.
 */
class WhatsAppReviewController extends Controller
{
    private const REASONS = ['rated_down', 'failed', 'handoff', 'no_knowledge'];

    public function index(Request $request): Response
    {
        $reason = in_array($request->query('reason'), self::REASONS, true) ? $request->query('reason') : null;
        $status = $request->query('status') === 'reviewed' ? 'reviewed' : 'pending';

        $runs = WhatsAppBotRun::query()
            ->notWellAnswered($reason)
            ->when($status === 'pending', fn ($q) => $q->whereNull('reviewed_at'), fn ($q) => $q->whereNotNull('reviewed_at'))
            ->with(['replies:id,bot_run_id,type,body,payload'])
            ->latest('id')
            ->paginate(15)->withQueryString()
            ->through(fn (WhatsAppBotRun $run) => [
                'id' => $run->id,
                'chat_id' => $run->chat_id,
                'is_group' => $run->is_group,
                'mode' => $run->mode,
                'audience' => self::audienceFor($run),
                'question' => (string) $run->question,
                'reason' => $run->attentionReason(),
                'rating' => $run->student_rating,
                'model' => $run->model,
                'error' => $run->error,
                'review_action' => $run->review_action,
                'created_at' => $run->created_at?->toIso8601String(),
                'replies' => $run->replies->map(fn (WhatsAppMessage $m) => $m->type === WhatsAppMessage::TYPE_DOCUMENT
                    ? ['type' => 'document', 'text' => (string) ($m->payload['file_content'] ?? ''), 'file_name' => (string) $m->body]
                    : ['type' => 'text', 'text' => (string) $m->body])->values(),
            ]);

        $pending = fn (?string $r) => WhatsAppBotRun::query()->notWellAnswered($r)->whereNull('reviewed_at')->count();

        return Inertia::render('WhatsApp/Review', [
            'runs' => $runs,
            'filters' => ['reason' => $reason ?? '', 'status' => $status],
            'counts' => ['all' => $pending(null), ...collect(self::REASONS)->mapWithKeys(fn ($r) => [$r => $pending($r)])->all()],
        ]);
    }

    /** Save the correct answer as an approved answer and mark the run reviewed. */
    public function correct(Request $request, WhatsAppBotRun $run, ApprovedAnswerRetriever $retriever): RedirectResponse
    {
        $data = $request->validate(BotApprovedAnswerController::rules());

        $answer = DB::transaction(function () use ($data, $run, $request) {
            $answer = BotApprovedAnswer::create([...$data, 'is_active' => true, 'source_run_id' => $run->id, 'created_by' => $request->user()?->id]);
            $this->markReviewed($run, WhatsAppBotRun::REVIEW_CORRECTED, $request);

            return $answer;
        });

        return $retriever->index($answer)
            ? back()->with('success', 'حُفظ الجواب المعتمد، وسيلتزم به البوت في الأسئلة المشابهة.')
            : back()->with('warning', 'حُفظ الجواب، لكن تعذّرت فهرسته؛ أعد المحاولة من صفحة الأجوبة المعتمدة.');
    }

    /** "The reply was fine" or "dismiss". */
    public function mark(Request $request, WhatsAppBotRun $run): RedirectResponse
    {
        $data = $request->validate(['action' => 'required|in:'.WhatsAppBotRun::REVIEW_OK.','.WhatsAppBotRun::REVIEW_DISMISSED]);
        $this->markReviewed($run, $data['action'], $request);

        return back()->with('success', 'تم.');
    }

    private function markReviewed(WhatsAppBotRun $run, string $action, Request $request): void
    {
        $run->update(['reviewed_at' => now(), 'reviewed_by' => $request->user()?->id, 'review_action' => $action]);
    }

    /** Default audience for a correction, from where the question was asked. */
    public static function audienceFor(WhatsAppBotRun $run): string
    {
        return $run->mode === 'technical' ? BotKnowledgeSource::AUDIENCE_TECHNICAL : BotKnowledgeSource::AUDIENCE_CUSTOMER;
    }
}
