<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotApprovedAnswer;
use App\Models\BotKnowledgeSource;
use App\Services\BotKnowledge\ApprovedAnswerRetriever;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** The team's approved answers: the bot follows their content for similar questions. */
class BotApprovedAnswerController extends Controller
{
    public function __construct(private ApprovedAnswerRetriever $retriever) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $answers = BotApprovedAnswer::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('question', 'like', "%{$search}%")->orWhere('answer', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(20)->withQueryString()
            ->through(fn (BotApprovedAnswer $a) => [
                'id' => $a->id,
                'question' => Str::limit($a->question, 120),
                'answer_excerpt' => Str::limit($a->answer, 100),
                'audience' => $a->audience,
                'is_active' => $a->is_active,
                'indexed' => $a->isIndexed(),
                'usage_count' => $a->usage_count,
                'last_used_at' => $a->last_used_at?->toIso8601String(),
                'from_review' => $a->source_run_id !== null,
            ]);

        return Inertia::render('BotKnowledge/ApprovedAnswers/Index', ['answers' => $answers, 'filters' => ['q' => $search]]);
    }

    public function create(): Response
    {
        return Inertia::render('BotKnowledge/ApprovedAnswers/Form');
    }

    public function store(Request $request): RedirectResponse
    {
        $answer = BotApprovedAnswer::create([...$this->validated($request), 'created_by' => $request->user()?->id]);

        return $this->indexed($answer, 'تمت إضافة الجواب المعتمد.');
    }

    public function edit(BotApprovedAnswer $approvedAnswer): Response
    {
        return Inertia::render('BotKnowledge/ApprovedAnswers/Form', [
            'answer' => $approvedAnswer->only(['id', 'question', 'answer', 'audience', 'is_active']) + ['indexed' => $approvedAnswer->isIndexed()],
        ]);
    }

    public function update(Request $request, BotApprovedAnswer $approvedAnswer): RedirectResponse
    {
        $data = $this->validated($request);
        $questionChanged = $data['question'] !== $approvedAnswer->question;
        $approvedAnswer->update($data);

        return $questionChanged || ! $approvedAnswer->isIndexed()
            ? $this->indexed($approvedAnswer, 'تم تحديث الجواب المعتمد.')
            : redirect()->route('admin.bot-knowledge.approved-answers.index')->with('success', 'تم تحديث الجواب المعتمد.');
    }

    public function destroy(BotApprovedAnswer $approvedAnswer): RedirectResponse
    {
        $approvedAnswer->delete();

        return redirect()->route('admin.bot-knowledge.approved-answers.index')->with('success', 'تم حذف الجواب المعتمد.');
    }

    public function toggleActive(BotApprovedAnswer $approvedAnswer): RedirectResponse
    {
        $approvedAnswer->update(['is_active' => ! $approvedAnswer->is_active]);

        return back()->with('success', 'تم تحديث الحالة.');
    }

    public function reindex(BotApprovedAnswer $approvedAnswer): RedirectResponse
    {
        return $this->retriever->index($approvedAnswer)
            ? back()->with('success', 'تمت فهرسة الجواب.')
            : back()->with('error', 'تعذّرت الفهرسة. تحقّق من إعداد نموذج التضمين (Embeddings) في إعدادات الذكاء الاصطناعي.');
    }

    private function indexed(BotApprovedAnswer $answer, string $message): RedirectResponse
    {
        $redirect = redirect()->route('admin.bot-knowledge.approved-answers.index');

        return $this->retriever->index($answer)
            ? $redirect->with('success', $message)
            : $redirect->with('warning', $message.' لكن تعذّرت فهرسته، فلن يستخدمه البوت حتى تنجح «إعادة الفهرسة».');
    }

    public static function rules(): array
    {
        return [
            'question' => 'required|string|max:2000',
            'answer' => 'required|string|max:20000',
            'audience' => 'required|in:'.implode(',', BotKnowledgeSource::AUDIENCES),
        ];
    }

    private function validated(Request $request): array
    {
        return [...$request->validate(self::rules()), 'is_active' => $request->boolean('is_active', true)];
    }
}
