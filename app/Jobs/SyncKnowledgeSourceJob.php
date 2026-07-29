<?php

namespace App\Jobs;

use App\Models\BotKnowledgeSource;
use App\Services\BotKnowledge\KnowledgeSourceSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SyncKnowledgeSourceJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(
        public int $sourceId,
    ) {
        $this->onQueue('default');
    }

    public function handle(KnowledgeSourceSyncService $syncService): void
    {
        $source = BotKnowledgeSource::find($this->sourceId);
        if (! $source) {
            return;
        }

        $syncService->sync($source);
    }

    public function failed(?Throwable $exception): void
    {
        $source = BotKnowledgeSource::find($this->sourceId);
        if (! $source) {
            return;
        }

        $source->update([
            'sync_status' => BotKnowledgeSource::STATUS_FAILED,
            'last_error' => $exception?->getMessage() ?? 'فشلت المزامنة.',
        ]);
    }
}
