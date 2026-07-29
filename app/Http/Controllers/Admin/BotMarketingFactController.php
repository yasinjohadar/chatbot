<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotMarketingFact;
use Illuminate\Http\Request;

class BotMarketingFactController extends Controller
{
    public function index()
    {
        $facts = BotMarketingFact::ordered()->paginate(20);

        return view('admin.pages.bot-knowledge.marketing-facts.index', compact('facts'));
    }

    public function create()
    {
        return view('admin.pages.bot-knowledge.marketing-facts.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        BotMarketingFact::create($validated);

        return redirect()->route('admin.bot-knowledge.marketing-facts.index')
            ->with('success', 'تمت إضافة الحقيقة التسويقية بنجاح.');
    }

    public function edit(BotMarketingFact $marketingFact)
    {
        return view('admin.pages.bot-knowledge.marketing-facts.edit', ['fact' => $marketingFact]);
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
