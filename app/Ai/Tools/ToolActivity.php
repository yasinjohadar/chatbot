<?php

namespace App\Ai\Tools;

/**
 * Collects what the assistant's tools did during one reply (shown in the dashboard "test reply"
 * and used to know whether a handoff was requested).
 */
class ToolActivity
{
    /** @var array<int, array{tool: string, input: string, sources: string[]}> */
    public array $calls = [];

    public bool $handoffRequested = false;

    /** Knowledge chunks found: retrieved up front for the prompt + returned by the search tool. */
    public int $knowledgeHits = 0;

    /** @var int[] team-approved answers given to the model for this reply */
    public array $approvedAnswerIds = [];

    public function record(string $tool, string $input, array $sources = []): void
    {
        $this->calls[] = ['tool' => $tool, 'input' => $input, 'sources' => array_values(array_unique($sources))];
    }

    /** @return string[] */
    public function sources(): array
    {
        return array_values(array_unique(array_merge(...array_map(fn ($c) => $c['sources'], $this->calls ?: [['sources' => []]]))));
    }
}
