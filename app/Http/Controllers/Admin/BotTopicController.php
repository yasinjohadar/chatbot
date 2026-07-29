<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotDomain;
use App\Models\BotTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BotTopicController extends Controller
{
    public function index()
    {
        $topics = BotTopic::with('domain')->ordered()->paginate(20);

        return view('admin.pages.bot-knowledge.topics.index', compact('topics'));
    }

    public function create()
    {
        $domains = BotDomain::active()->ordered()->get();

        return view('admin.pages.bot-knowledge.topics.create', compact('domains'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        BotTopic::create($validated);

        return redirect()->route('admin.bot-knowledge.topics.index')
            ->with('success', 'تم إنشاء الموضوع بنجاح.');
    }

    public function edit(BotTopic $topic)
    {
        $domains = BotDomain::active()->ordered()->get();

        return view('admin.pages.bot-knowledge.topics.edit', compact('topic', 'domains'));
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
