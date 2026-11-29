<?php

namespace App\Ai\Tools;

use App\Models\BotMarketingFact;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/** Current offers and prices, to be quoted word for word (customer assistant only). */
class GetMarketingFacts implements Tool
{
    public function __construct(private ToolActivity $activity) {}

    public function name(): string
    {
        return 'get_marketing_facts';
    }

    public function description(): Stringable|string
    {
        return 'Get the current official offers, prices and promotions. Their text must be quoted exactly, never changed or estimated.';
    }

    public function handle(Request $request): Stringable|string
    {
        $facts = BotMarketingFact::query()->currentlyValid()->ordered()->get();
        $this->activity->record($this->name(), '');

        if ($facts->isEmpty()) {
            return 'لا توجد عروض أو أسعار معتمدة حالياً.';
        }

        return $facts->map(fn ($f) => '- '.$f->title.': '.trim($f->exact_text))->implode("\n");
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
