<?php

namespace App\Console\Commands;

use App\Jobs\SyncKnowledgeSourceJob;
use App\Models\BotKnowledgeSource;
use Illuminate\Console\Command;

class SyncDueKnowledgeSourcesCommand extends Command
{
    protected $signature = 'bot-knowledge:sync-due';

    protected $description = 'Queue sync for knowledge sources that are due for refresh';

    public function handle(): int
    {
        $sources = BotKnowledgeSource::dueForSync()->get();

        foreach ($sources as $source) {
            $source->update(['sync_status' => BotKnowledgeSource::STATUS_PENDING]);
            SyncKnowledgeSourceJob::dispatch($source->id);
            $this->info("Queued source #{$source->id} ({$source->name})");
        }

        $this->info('Queued '.$sources->count().' source(s).');

        return self::SUCCESS;
    }
}
