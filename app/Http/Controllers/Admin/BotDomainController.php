<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotDomain;
use Illuminate\Http\Request;

class BotDomainController extends Controller
{
    public function index()
    {
        $domains = BotDomain::withCount('topics')->ordered()->paginate(20);

        return view('admin.pages.bot-knowledge.domains.index', compact('domains'));
    }

    public function create()
    {
        return view('admin.pages.bot-knowledge.domains.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        BotDomain::create($validated);

        return redirect()->route('admin.bot-knowledge.domains.index')
            ->with('success', 'تم إنشاء النطاق بنجاح.');
    }

    public function edit(BotDomain $domain)
    {
        return view('admin.pages.bot-knowledge.domains.edit', compact('domain'));
    }

    public function update(Request $request, BotDomain $domain)
    {
        $validated = $this->validated($request);

        $domain->update($validated);

        return redirect()->route('admin.bot-knowledge.domains.index')
            ->with('success', 'تم تحديث النطاق بنجاح.');
    }

    public function destroy(BotDomain $domain)
    {
        $domain->delete();

        return redirect()->route('admin.bot-knowledge.domains.index')
            ->with('success', 'تم حذف النطاق بنجاح.');
    }

    public function toggleActive(BotDomain $domain)
    {
        $domain->update(['is_active' => ! $domain->is_active]);

        return back()->with('success', 'تم تحديث حالة النطاق.');
    }

    protected function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }
}
