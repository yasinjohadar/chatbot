<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppLead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** People who showed interest in a private chat: status pipeline, notes, CSV export. */
class WhatsAppLeadController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $leads = $this->query($filters)
            ->with('chat:id,last_message_at')
            ->latest('updated_at')
            ->paginate(20)->withQueryString()
            ->through(fn (WhatsAppLead $lead) => [
                'id' => $lead->id,
                'chat_id' => $lead->chat_id,
                'name' => $lead->name,
                'phone' => $lead->phone,
                'interest' => $lead->interest,
                'summary' => $lead->summary,
                'status' => $lead->status,
                'notes' => $lead->notes,
                'follow_up_sent_at' => $lead->follow_up_sent_at?->toIso8601String(),
                'last_message_at' => $lead->chat?->last_message_at?->toIso8601String(),
                'created_at' => $lead->created_at?->toIso8601String(),
            ]);

        return Inertia::render('WhatsApp/Leads', [
            'leads' => $leads,
            'filters' => $filters,
            'counts' => WhatsAppLead::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n),
            'interests' => WhatsAppLead::query()->whereNotNull('interest')->distinct()->orderBy('interest')->limit(100)->pluck('interest'),
        ]);
    }

    public function update(Request $request, WhatsAppLead $lead): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'sometimes|required|in:'.implode(',', WhatsAppLead::STATUSES),
            'notes' => 'sometimes|nullable|string|max:5000',
        ]);
        $lead->update($data);

        return back()->with('success', 'تم التحديث.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $labels = ['new' => 'جديد', 'contacted' => 'تم التواصل', 'enrolled' => 'سجّل', 'not_interested' => 'غير مهتم'];

        return response()->streamDownload(function () use ($filters, $labels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Arabic correctly
            fputcsv($out, ['الاسم', 'الرقم', 'الاهتمام', 'الملخص', 'الحالة', 'ملاحظات', 'المتابعة أُرسلت', 'تاريخ التسجيل']);
            $this->query($filters)->orderBy('id')->lazyById(500)->each(function (WhatsAppLead $lead) use ($out, $labels) {
                fputcsv($out, [
                    $lead->name, $lead->phone, $lead->interest, $lead->summary, $labels[$lead->status] ?? $lead->status,
                    $lead->notes, $lead->follow_up_sent_at?->format('Y-m-d H:i'), $lead->created_at?->format('Y-m-d H:i'),
                ]);
            });
            fclose($out);
        }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{status: string, interest: string, q: string} */
    private function filters(Request $request): array
    {
        return [
            'status' => in_array($request->query('status'), WhatsAppLead::STATUSES, true) ? (string) $request->query('status') : '',
            'interest' => trim((string) $request->query('interest', '')),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    private function query(array $filters): Builder
    {
        return WhatsAppLead::query()
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['interest'] !== '', fn ($q) => $q->where('interest', $filters['interest']))
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$filters['q']}%")
                ->orWhere('phone', 'like', "%{$filters['q']}%")
                ->orWhere('summary', 'like', "%{$filters['q']}%")));
    }
}
