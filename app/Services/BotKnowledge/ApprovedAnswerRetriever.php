<?php

namespace App\Services\BotKnowledge;

use App\Ai\Support\AiConfiguration;
use App\Models\BotApprovedAnswer;
use Illuminate\Support\Collection;

/**
 * Finds the team's approved answers whose question means the same as the user's,
 * and keeps their question embeddings up to date.
 */
class ApprovedAnswerRetriever
{
    public const DEFAULT_MIN_SCORE = 0.80;

    public function __construct(private EmbeddingService $embeddings) {}

    /**
     * @param  string  $audience  customer | technical
     * @return Collection<int, BotApprovedAnswer> best first, at most $limit
     */
    public function find(string $question, string $audience, float $minScore = self::DEFAULT_MIN_SCORE, int $limit = 3): Collection
    {
        $question = trim($question);
        if ($question === '' || ! BotApprovedAnswer::query()->active()->forAudience($audience)->whereNotNull('embedding')->exists()) {
            return collect();
        }

        $vector = $this->embeddings->embed($question);
        if ($vector === null) {
            return collect();
        }

        return BotApprovedAnswer::query()->active()->forAudience($audience)->whereNotNull('embedding')->get()
            ->filter(fn (BotApprovedAnswer $a) => is_array($a->embedding) && count($a->embedding) === count($vector))
            ->map(fn (BotApprovedAnswer $a) => [$a, $this->embeddings->cosineSimilarity($vector, $a->embedding)])
            ->filter(fn ($pair) => $pair[1] >= $minScore)
            ->sortByDesc(fn ($pair) => $pair[1])
            ->take($limit)
            ->map(fn ($pair) => $pair[0])
            ->values();
    }

    /** (Re)compute the question embedding. Returns false when the embedding service failed. */
    public function index(BotApprovedAnswer $answer): bool
    {
        $vector = $this->embeddings->embed($answer->question);
        $answer->forceFill([
            'embedding' => $vector,
            'embedding_model' => $vector === null ? null : AiConfiguration::embeddingsModel(),
        ])->save();

        return $vector !== null;
    }

    /** Prompt section with top priority (empty when nothing matched). */
    public static function formatForPrompt(Collection $answers): string
    {
        if ($answers->isEmpty()) {
            return '';
        }

        $lines = [
            '=== أجوبة معتمدة من الفريق (الأولوية القصوى) ===',
            '- إن كان سؤال المستخدم يطابق أحدها في المعنى، أجب بمضمونه بدقة: يمكنك إعادة الصياغة، ولا تغيّر الحقائق أو الأرقام أو الكود.',
            '- إن كان السؤال مختلفاً فعلاً عنها، تجاهلها.',
        ];
        foreach ($answers as $answer) {
            $lines[] = "\nس: ".trim($answer->question)."\nج: ".trim($answer->answer);
        }

        return implode("\n", $lines);
    }
}
