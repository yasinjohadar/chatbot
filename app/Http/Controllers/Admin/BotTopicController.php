<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotDomain;
use App\Models\BotTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BotTopicController extends Controller
{
    public function index(): Response
    {
        $topics = BotTopic::with('domain')->ordered()->paginate(20)->withQueryString()
            ->through(fn (BotTopic $topic) => [
                'id' => $topic->id,
                'name' => $topic->name,
                'domain_name' => $topic->domain?->name,
                'keywords_excerpt' => Str::limit(implode('، ', $topic->keywordsList()), 60),
                'is_active' => (bool) $topic->is_active,
            ]);

        return Inertia::render('BotKnowledge/Topics/Index', compact('topics'));
    }

    public function create(): Response
    {
        return Inertia::render('BotKnowledge/Topics/Form', [
            'domains' => $this->domainOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        BotTopic::create($validated);

        return redirect()->route('admin.bot-knowledge.topics.index')
            ->with('success', 'تم إنشاء الموضوع بنجاح.');
    }

    public function edit(BotTopic $topic): Response
    {
        return Inertia::render('BotKnowledge/Topics/Form', [
            'domains' => $this->domainOptions(),
            'topic' => [
                'id' => $topic->id,
                'bot_domain_id' => $topic->bot_domain_id,
                'name' => $topic->name,
                'keywords' => implode(', ', $topic->keywordsList()),
                'reply_guidelines' => $topic->reply_guidelines,
                'sort_order' => $topic->sort_order,
                'is_active' => (bool) $topic->is_active,
            ],
        ]);
    }

    /** @return array<int, array{id: int, name: string}> */
    protected function domainOptions(): array
    {
        return BotDomain::active()->ordered()->get(['id', 'name'])
            ->map(fn (BotDomain $d) => ['id' => $d->id, 'name' => $d->name])
            ->all();
    }

    public function update(Request $request, BotTopic $topic)
    {
        $validated = $this->validated($request);

        $topic->update($validated);

        return redirect()->route('admin.bot-knowledge.topics.index')
            ->with('success', 'تم تحديث الموضوع بنجاح.');
    }

    public function destroy(BotTopic $topic)
    {
        $topic->delete();

        return redirect()->route('admin.bot-knowledge.topics.index')
            ->with('success', 'تم حذف الموضوع بنجاح.');
    }

    public function toggleActive(BotTopic $topic)
    {
        $topic->update(['is_active' => ! $topic->is_active]);

        return back()->with('success', 'تم تحديث حالة الموضوع.');
    }

    protected function validated(Request $request): array
    {
        $validated = $request->validate([
            'bot_domain_id' => 'required|exists:bot_domains,id',
            'name' => 'required|string|max:255',
            'keywords' => 'nullable|string|max:2000',
            'reply_guidelines' => 'nullable|string|max:5000',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['keywords'] = collect(preg_split('/[,\n]+/u', (string) $request->input('keywords', '')))
            ->map(fn ($k) => Str::of($k)->trim()->toString())
            ->filter()
            ->values()
            ->all();

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }
}
