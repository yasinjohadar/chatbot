<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BotDomainController extends Controller
{
    public function index(): Response
    {
        $domains = BotDomain::withCount('topics')->ordered()->paginate(20)->withQueryString()
            ->through(fn (BotDomain $domain) => [
                'id' => $domain->id,
                'name' => $domain->name,
                'description_excerpt' => Str::limit((string) $domain->description, 60),
                'topics_count' => $domain->topics_count,
                'sort_order' => $domain->sort_order,
                'is_active' => (bool) $domain->is_active,
            ]);

        return Inertia::render('BotKnowledge/Domains/Index', compact('domains'));
    }

    public function create(): Response
    {
        return Inertia::render('BotKnowledge/Domains/Form');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        BotDomain::create($validated);

        return redirect()->route('admin.bot-knowledge.domains.index')
            ->with('success', 'تم إنشاء النطاق بنجاح.');
    }

    public function edit(BotDomain $domain): Response
    {
        return Inertia::render('BotKnowledge/Domains/Form', [
            'domain' => [
                'id' => $domain->id,
                'name' => $domain->name,
                'description' => $domain->description,
                'sort_order' => $domain->sort_order,
                'is_active' => (bool) $domain->is_active,
            ],
        ]);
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
