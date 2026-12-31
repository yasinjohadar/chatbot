<?php

namespace App\Ai\Tools;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppLead;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Saves (or updates) the private chat's lead when the user shows real interest.
 * One lead per chat; nothing is saved in the dashboard "test reply" (no chat).
 */
class SaveLead implements Tool
{
    public function __construct(
        private ?WhatsAppChat $chat,
        private ToolActivity $activity,
    ) {}

    public function name(): string
    {
        return 'save_lead';
    }

    public function description(): Stringable|string
    {
        return 'Record that the user is genuinely interested in enrolling / subscribing / a specific service, so the team can follow up. '
            .'Call it once when the interest is clear (and again only if the interest changes). Never ask the user for data just to fill it.';
    }

    public function handle(Request $request): Stringable|string
    {
        $interest = mb_substr(trim((string) ($request['interest'] ?? '')), 0, 190);
        $summary = mb_substr(trim((string) ($request['summary'] ?? '')), 0, 2000);
        $name = mb_substr(trim((string) ($request['name'] ?? '')), 0, 190);
        $this->activity->record($this->name(), $interest);

        if ($this->chat && ! $this->chat->is_group) {
            $lead = WhatsAppLead::firstOrNew(['chat_id' => $this->chat->id]);
            $contact = WhatsAppContact::where('wa_id', $this->chat->chat_jid)->first();
            $lead->fill(array_filter([
                'contact_id' => $contact?->id,
                'phone' => WhatsAppLead::phoneFromJid($this->chat->chat_jid),
                'interest' => $interest,
                'summary' => $summary,
                'name' => $name ?: ($lead->name ?: ($contact?->name ?: $this->chat->title)),
            ], fn ($v) => $v !== null && $v !== ''));
            $lead->status ??= WhatsAppLead::STATUS_NEW;
            $lead->save();

            Log::channel('whatsapp')->info('AutoResponder: lead saved', ['chat_id' => $this->chat->id, 'lead_id' => $lead->id]);
        }

        return 'تم تسجيل اهتمام المستخدم للفريق. تابع الإجابة عن سؤاله بشكل طبيعي، ولا تذكر أنك سجّلته.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'interest' => $schema->string()->description('What they are interested in (program, course or service), short, in Arabic.')->required(),
            'summary' => $schema->string()->description('One-sentence summary of what they want, in Arabic.'),
            'name' => $schema->string()->description('Their name, only if they said it.'),
        ];
    }
}
