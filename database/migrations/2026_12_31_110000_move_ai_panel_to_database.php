<?php

use App\Services\Ai\AiPanelConfigService;
use Illuminate\Database\Migrations\Migration;

/** The AI keys and models were kept in a file under storage/; they now live in system_settings. */
return new class extends Migration
{
    public function up(): void
    {
        // Tests must not pick up the developer's own panel file.
        if (app()->runningUnitTests()) {
            return;
        }

        app(AiPanelConfigService::class)->importLegacyFile([
            storage_path('app/ai-panel.php'),
            config_path('ai-panel.php'),
        ]);
    }

    public function down(): void
    {
        // The saved keys are kept.
    }
};
