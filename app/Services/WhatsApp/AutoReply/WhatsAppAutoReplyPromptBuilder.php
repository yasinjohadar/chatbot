<?php

namespace App\Services\WhatsApp\AutoReply;

use App\Models\BotDomain;
use App\Models\BotMarketingFact;
use App\Services\BotKnowledge\KnowledgeRetriever;
use Illuminate\Support\Facades\Cache;

class WhatsAppAutoReplyPromptBuilder
{
    public function __construct(
        private KnowledgeRetriever $retriever,
    ) {}

    public function buildSystemPrompt(array $settings, ?string $userQuestion = null): string
    {
        $custom = trim($settings['auto_reply_ai_system_prompt'] ?? '');
        $faq = trim($settings['auto_reply_faq_context'] ?? '');

        if ($custom !== '') {
            $base = $custom;
        } else {
            $base = implode("\n", [
                'أنت مساعد آلي رسمي يرد على استفسارات العملاء عبر واتساب.',
                '- أجب بالعربية الفصحى المبسّطة، بأسلوب مهني وودود.',
                '- نظّم الرد: ترحيب قصير → جواب مباشر → خطوة تالية إن لزم.',
                '- لا تطلب ولا تفترض بيانات شخصية (اسم، فاتورة، رقم حساب).',
                '- 2–4 جمل كحد أقصى للرد الكامل.',
                '- لا markdown ولا قوائم طويلة.',
            ]);
        }

        $base .= "\n\n".$this->buildKnowledgeBaseRules();

        $domainsSection = $this->buildDomainsAndTopicsSection();
        if ($domainsSection !== '') {
            $base .= "\n\n".$domainsSection;
        }

        $marketingSection = $this->buildMarketingFactsSection();
        if ($marketingSection !== '') {
            $base .= "\n\n".$marketingSection;
        }

        // RAG retrieval based on the current user question
        if ($userQuestion !== null && trim($userQuestion) !== '') {
            $chunks = $this->retriever->retrieve($userQuestion, 6);
            $ragSection = $this->retriever->formatForPrompt($chunks);
            if ($ragSection !== '') {
                $base .= "\n\n".$ragSection;
            }
        }

        if ($faq !== '') {
            $base .= "\n\n=== FAQ ===\n".$faq;
        }

        if ($domainsSection === '' && $faq === '') {
            $base .= "\n".implode("\n", [
                '- إن لم توجد مقاطع مسترجعة كافية، أجب بحذر ضمن معرفتك العامة فقط عندما يكون السؤال واضحاً.',
                '- إن السؤال يتطلب بيانات حساب أو إجراء إداري: وجّه بلطف للتواصل مع فريق الدعم.',
            ]);
        }

        return $base;
    }

    protected function buildKnowledgeBaseRules(): string
    {
        return implode("\n", [
            '=== قواعد إلزامية ===',
            '- أجب فقط ضمن النطاقات والمواضيع المذكورة أدناه (إن وُجدت). أي سؤال خارج هذه النطاقات: اعتذر بلطف ووجّه المستخدم للتواصل مع فريق الدعم البشري، ولا تحاول الإجابة عليه.',
            '- عند ذكر أي عرض أو سعر أو وعد تسويقي، استخدم فقط النصوص الواردة في قسم "الحقائق التسويقية" أدناه حرفياً. لا تخترع أرقاماً أو أسعاراً أو عروضاً غير مذكورة هناك.',
            '- إذا لم يوجد في الحقائق التسويقية ما يجيب عن سؤال تسويقي محدد، صرّح بأن هذه المعلومة غير متاحة لديك حالياً ووجّه للتواصل مع فريق المبيعات/الدعم.',
            '- استخدم المقاطع المسترجعة من مصادر المعرفة (إن وُجدت) كمرجع أساسي للإجابة التقنية/التوثيقية. لا تختلق تفاصيل غير موجودة فيها.',
        ]);
    }

    protected function buildDomainsAndTopicsSection(): string
    {
        $domains = Cache::remember('bot_kb:domains_topics', 60, function () {
            return BotDomain::query()
                ->active()
                ->ordered()
                ->with(['topics' => fn ($q) => $q->active()->ordered()])
                ->get();
        });

        if ($domains->isEmpty()) {
            return '';
        }

        $lines = ['=== النطاقات والمواضيع المسموح بها ==='];

        foreach ($domains as $domain) {
            $lines[] = '# '.$domain->name.($domain->description ? ' — '.$domain->description : '');

            foreach ($domain->topics as $topic) {
                $keywords = method_exists($topic, 'keywordsList') ? $topic->keywordsList() : [];
                $topicLine = '  - '.$topic->name;
                if ($keywords !== []) {
                    $topicLine .= ' (كلمات مرتبطة: '.implode('، ', $keywords).')';
                }
                $lines[] = $topicLine;

                if (trim((string) $topic->reply_guidelines) !== '') {
                    $lines[] = '    إرشادات الرد: '.trim($topic->reply_guidelines);
                }
            }
        }

        return implode("\n", $lines);
    }

    protected function buildMarketingFactsSection(): string
    {
        $facts = Cache::remember('bot_kb:marketing_facts', 60, function () {
            return BotMarketingFact::query()->currentlyValid()->ordered()->get();
        });

        if ($facts->isEmpty()) {
            return '';
        }

        $lines = ['=== الحقائق التسويقية (نصوص إلزامية حرفية) ==='];

        foreach ($facts as $fact) {
            $lines[] = '- '.$fact->title.': '.trim($fact->exact_text);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  string[]  $incomingMessages
     * @return array<int, array{role: string, content: string}>
     */
    public function buildChatMessages(array $settings, array $incomingMessages): array
    {
        $combined = implode("\n", array_filter(array_map('trim', $incomingMessages)));
        if ($combined === '') {
            $combined = 'مرحباً';
        }

        return [
            ['role' => 'system', 'content' => $this->buildSystemPrompt($settings, $combined)],
            ['role' => 'user', 'content' => $combined],
        ];
    }
}
