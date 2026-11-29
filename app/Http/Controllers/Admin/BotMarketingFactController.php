<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotMarketingFact;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BotMarketingFactController extends Controller
{
    public function index(): Response
    {
        $facts = BotMarketingFact::ordered()->paginate(20)->withQueryString()
            ->through(fn (BotMarketingFact $fact) => [
                'id' => $fact->id,
                'title' => $fact->title,
                'text_excerpt' => Str::limit((string) $fact->exact_text, 70),
                'priority' => $fact->priority,
                'starts_at' => $fact->starts_at?->format('Y-m-d'),
                'ends_at' => $fact->ends_at?->format('Y-m-d'),
                'is_active' => (bool) $fact->is_active,
            ]);

        return Inertia::render('BotKnowledge/MarketingFacts/Index', compact('facts'));
    }

    public function create(): Response
    {
        return Inertia::render('BotKnowledge/MarketingFacts/Form');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        BotMarketingFact::create($validated);

        return redirect()->route('admin.bot-knowledge.marketing-facts.index')
            ->with('success', 'تمت إضافة الحقيقة التسويقية بنجاح.');
    }

    public function edit(BotMarketingFact $marketingFact): Response
    {
        return Inertia::render('BotKnowledge/MarketingFacts/Form', [
            'fact' => [
                'id' => $marketingFact->id,
                'title' => $marketingFact->title,
                'exact_text' => $marketingFact->exact_text,
                'priority' => $marketingFact->priority,
                'starts_at' => $marketingFact->starts_at?->format('Y-m-d'),
                'ends_at' => $marketingFact->ends_at?->format('Y-m-d'),
                'is_active' => (bool) $marketingFact->is_active,
            ],
        ]);
    }

    public function update(Request $request, BotMarketingFact $marketingFact)
    {
        $validated = $this->validated($request);

        $marketingFact->update($validated);

        return redirect()->route('admin.bot-knowledge.marketing-facts.index')
            ->with('success', 'تم تحديث الحقيقة التسويقية بنجاح.');
    }

    public function destroy(BotMarketingFact $marketingFact)
    {
        $marketingFact->delete();

        return redirect()->route('admin.bot-knowledge.marketing-facts.index')
            ->with('success', 'تم حذف الحقيقة التسويقية بنجاح.');
    }

    public function toggleActive(BotMarketingFact $marketingFact)
    {
        $marketingFact->update(['is_active' => ! $marketingFact->is_active]);

        return back()->with('success', 'تم تحديث الحالة.');
    }

    protected function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'exact_text' => 'required|string|max:2000',
            'priority' => 'nullable|integer|min:0|max:1000',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['priority'] = $validated['priority'] ?? 0;

        return $validated;
    }
}
