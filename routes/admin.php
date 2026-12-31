<?php

use App\Http\Controllers\Admin\AppStorageAnalyticsController;
use App\Http\Controllers\Admin\AppStorageController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BackupScheduleController;
use App\Http\Controllers\Admin\BackupSettingsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EvolutionInstanceController;
use App\Http\Controllers\Admin\EvolutionSendController;
use App\Http\Controllers\Admin\EvolutionSettingsController;
use App\Http\Controllers\Admin\EvolutionWebhookAdminController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MediaMonitoringController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\StorageDiskMappingController;
use App\Http\Controllers\Admin\StorageMigrationController;
use App\Http\Controllers\Admin\StorageSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WhatsAppMessageController;
use App\Http\Controllers\Admin\WhatsAppSettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Here is where you can register admin routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::middleware(['auth', 'check.user.active'])->prefix('admin')->name('admin.')->group(function () {
    // لوحة التحكم الرئيسية
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // المستخدمون
    Route::resource('users', UserController::class);
    Route::post('users/{user}/update-password', [UserController::class, 'updatePassword'])->name('users.update-password');
    Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

    // الصلاحيات والأدوار
    Route::resource('roles', RoleController::class);

    // ========== Email Settings Routes ==========
    Route::prefix('settings/email')->name('settings.email.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\EmailSettingController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\EmailSettingController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\EmailSettingController::class, 'store'])->name('store');
        Route::post('/test-temp', [\App\Http\Controllers\Admin\EmailSettingController::class, 'testTemp'])->name('test-temp');
        Route::get('/{emailSetting}/edit', [\App\Http\Controllers\Admin\EmailSettingController::class, 'edit'])->name('edit');
        Route::put('/{emailSetting}', [\App\Http\Controllers\Admin\EmailSettingController::class, 'update'])->name('update');
        Route::delete('/{emailSetting}', [\App\Http\Controllers\Admin\EmailSettingController::class, 'destroy'])->name('destroy');
        Route::post('/{emailSetting}/activate', [\App\Http\Controllers\Admin\EmailSettingController::class, 'activate'])->name('activate');
        Route::post('/{emailSetting}/test', [\App\Http\Controllers\Admin\EmailSettingController::class, 'test'])->name('test');
        Route::get('/provider/{provider}', [\App\Http\Controllers\Admin\EmailSettingController::class, 'getProviderPreset'])->name('provider.preset');
    });

    // ========== Site Settings Routes ==========
    Route::prefix('settings/site')->name('settings.site.')->group(function () {
        Route::get('/', [SiteSettingController::class, 'index'])->name('index');
        Route::put('/', [SiteSettingController::class, 'update'])->name('update');
    });

    // ========== Backup Settings Routes ==========
    Route::prefix('settings/backup')->name('settings.backup.')->group(function () {
        Route::get('/', [BackupSettingsController::class, 'index'])->name('index');
        Route::put('/', [BackupSettingsController::class, 'update'])->name('update');
        Route::post('/test-webhook', [BackupSettingsController::class, 'testWebhook'])->name('test-webhook');
    });

    // ========== Storage Settings Routes ==========
    Route::prefix('settings/storage')->name('settings.storage.')->group(function () {
        Route::get('/', [StorageSettingsController::class, 'index'])->name('index');
        Route::put('/', [StorageSettingsController::class, 'update'])->name('update');
    });

    // ========== Storage Migration Routes ==========
    Route::prefix('storage-migration')->name('storage-migration.')->group(function () {
        Route::get('/', [StorageMigrationController::class, 'index'])->name('index');
        Route::get('analyze/{disk?}', [StorageMigrationController::class, 'analyze'])->name('analyze');
        Route::post('migrate', [StorageMigrationController::class, 'startMigration'])->name('migrate');
        Route::post('migrate-all', [StorageMigrationController::class, 'startAllMigration'])->name('migrate-all');
        Route::get('batch/{batchId}', [StorageMigrationController::class, 'batchStatus'])->name('batch-status');
        Route::post('batch/{batchId}/cancel', [StorageMigrationController::class, 'cancelBatch'])->name('batch-cancel');
        Route::get('verify/{diskName}', [StorageMigrationController::class, 'verify'])->name('verify');
        Route::post('cleanup/{diskName}', [StorageMigrationController::class, 'cleanup'])->name('cleanup');
        Route::get('batches', [StorageMigrationController::class, 'batches'])->name('batches');
    });

    // ========== Media Monitoring ==========
    Route::prefix('media-monitoring')->name('media-monitoring.')->group(function () {
        Route::get('/', [MediaMonitoringController::class, 'index'])->name('index');
        Route::post('retry-conversion/{conversion}', [MediaMonitoringController::class, 'retryConversion'])->name('retry-conversion');
        Route::post('retry-dead-letter/{deadLetter}', [MediaMonitoringController::class, 'retryDeadLetter'])->name('retry-dead-letter');
        Route::post('cleanup-orphans', [MediaMonitoringController::class, 'cleanupOrphans'])->name('cleanup-orphans');
        Route::post('cleanup-soft-deleted', [MediaMonitoringController::class, 'cleanupSoftDeleted'])->name('cleanup-soft-deleted');
    });

    // ========== Media Management ==========
    Route::prefix('media')->name('media.')->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::get('/dead-letters', [MediaController::class, 'deadLetters'])->name('dead-letters');
        Route::post('/dead-letters/{deadLetter}/retry', [MediaController::class, 'retryDeadLetter'])->name('dead-letters.retry');
        Route::delete('/dead-letters/{deadLetter}', [MediaController::class, 'deleteDeadLetter'])->name('dead-letters.delete');
        Route::post('/dead-letters/resolve-all', [MediaController::class, 'resolveAllDeadLetters'])->name('dead-letters.resolve-all');
        Route::get('/conversions', [MediaController::class, 'conversions'])->name('conversions');
        Route::post('/conversions/{conversion}/retry', [MediaController::class, 'retryConversion'])->name('retry-conversion');
        Route::delete('/conversions/{conversion}', [MediaController::class, 'deleteConversion'])->name('delete-conversion');
        Route::get('/orphans', [MediaController::class, 'orphans'])->name('orphans');
        Route::post('/orphans/delete', [MediaController::class, 'deleteOrphans'])->name('delete-orphans');
        Route::get('/{medium}', [MediaController::class, 'show'])->name('show');
        Route::delete('/{medium}', [MediaController::class, 'destroy'])->name('destroy');
        Route::delete('/{medium}/soft', [MediaController::class, 'softDelete'])->name('soft-delete');
        Route::post('/{medium}/restore', [MediaController::class, 'restore'])->name('restore');
        Route::post('/{medium}/sync', [MediaController::class, 'syncNow'])->name('sync');
    });

    // ========== App Storage Routes ==========
    Route::prefix('storage')->name('storage.')->group(function () {
        Route::get('/', [AppStorageController::class, 'index'])->name('index');
        Route::get('/create', [AppStorageController::class, 'create'])->name('create');
        Route::post('/', [AppStorageController::class, 'store'])->name('store');
        Route::get('/{config}/edit', [AppStorageController::class, 'edit'])->name('edit');
        Route::put('/{config}', [AppStorageController::class, 'update'])->name('update');
        Route::delete('/{config}', [AppStorageController::class, 'destroy'])->name('destroy');
        Route::post('/{config}/test', [AppStorageController::class, 'test'])->name('test');
        Route::post('/test-connection', [AppStorageController::class, 'testConnection'])->name('test-connection');
        Route::get('/analytics', [AppStorageAnalyticsController::class, 'index'])->name('analytics');
    });

    // ========== Backup Routes ==========
    Route::prefix('backups')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::get('/create', [BackupController::class, 'create'])->name('create');
        Route::post('/', [BackupController::class, 'store'])->name('store');
        Route::get('/{backup}', [BackupController::class, 'show'])->name('show');
        Route::delete('/{backup}', [BackupController::class, 'destroy'])->name('destroy');
        Route::get('/{backup}/download', [BackupController::class, 'download'])->name('download');
        Route::post('/{backup}/restore', [BackupController::class, 'restore'])->name('restore');
        Route::get('/{backup}/status', [BackupController::class, 'status'])->name('status');
        Route::get('/{backup}/restore-status', [BackupController::class, 'restoreStatus'])->name('restore-status');
        Route::post('/{backup}/run', [BackupController::class, 'run'])->name('run');
    });

    // ========== Backup Schedule Routes ==========
    Route::prefix('backup-schedules')->name('backup-schedules.')->group(function () {
        Route::get('/', [BackupScheduleController::class, 'index'])->name('index');
        Route::get('/create', [BackupScheduleController::class, 'create'])->name('create');
        Route::post('/', [BackupScheduleController::class, 'store'])->name('store');
        Route::get('/{schedule}/edit', [BackupScheduleController::class, 'edit'])->name('edit');
        Route::put('/{schedule}', [BackupScheduleController::class, 'update'])->name('update');
        Route::delete('/{schedule}', [BackupScheduleController::class, 'destroy'])->name('destroy');
        Route::post('/{schedule}/execute', [BackupScheduleController::class, 'execute'])->name('execute');
        Route::post('/{schedule}/toggle-active', [BackupScheduleController::class, 'toggleActive'])->name('toggle-active');
    });

    // Legacy backup-storage URLs → unified app storage
    Route::redirect('backup-storage', '/admin/storage')->name('backup-storage.index');
    Route::redirect('backup-storage/create', '/admin/storage/create')->name('backup-storage.create');
    Route::redirect('backup-storage/analytics', '/admin/storage/analytics')->name('backup-storage.analytics');

    // ========== Storage Disk Mappings Routes ==========
    Route::prefix('storage-disk-mappings')->name('storage-disk-mappings.')->group(function () {
        Route::get('/', [StorageDiskMappingController::class, 'index'])->name('index');
        Route::get('/create', [StorageDiskMappingController::class, 'create'])->name('create');
        Route::post('/', [StorageDiskMappingController::class, 'store'])->name('store');
        Route::get('/{mapping}/edit', [StorageDiskMappingController::class, 'edit'])->name('edit');
        Route::put('/{mapping}', [StorageDiskMappingController::class, 'update'])->name('update');
        Route::delete('/{mapping}', [StorageDiskMappingController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('ai')->name('ai.')->group(function () {
        // Content
        Route::post('content/summarize', [\App\Http\Controllers\Admin\AIContentController::class, 'summarize'])->name('content.summarize');
        Route::post('content/improve', [\App\Http\Controllers\Admin\AIContentController::class, 'improve'])->name('content.improve');
        Route::post('content/grammar-check', [\App\Http\Controllers\Admin\AIContentController::class, 'grammarCheck'])->name('content.grammar-check');

        // Settings & models (saved in the database)
        Route::get('settings', [\App\Http\Controllers\Admin\AISettingsController::class, 'index'])->name('settings.index');
        Route::put('settings', [\App\Http\Controllers\Admin\AISettingsController::class, 'update'])->name('settings.update');
        Route::post('models/test-connection', [\App\Http\Controllers\Admin\AiModelConfigController::class, 'testConnection'])
            ->name('models.test-connection');
        Route::post('models/import-catalog', [\App\Http\Controllers\Admin\AiModelConfigController::class, 'importCatalog'])
            ->name('models.import-catalog');
        Route::resource('models', \App\Http\Controllers\Admin\AiModelConfigController::class)
            ->except(['show']);
    });

    // WhatsApp Settings Routes
    Route::prefix('whatsapp-settings')
        ->middleware(['role:admin'])
        ->name('whatsapp-settings.')
        ->group(function () {
            Route::get('/', [WhatsAppSettingsController::class, 'index'])->name('index');
            Route::post('/', [WhatsAppSettingsController::class, 'update'])->name('update');
            Route::post('/test-connection', [WhatsAppSettingsController::class, 'testConnection'])->name('test-connection');
            Route::post('/test-reply', [WhatsAppSettingsController::class, 'testReply'])->name('test-reply');
            Route::get('/groups', [WhatsAppSettingsController::class, 'groups'])->name('groups');
        });

    // Conversations handed to a human / where the bot is paused
    Route::prefix('whatsapp-chats')
        ->middleware(['role:admin'])
        ->name('whatsapp-chats.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WhatsAppChatController::class, 'index'])->name('index');
            Route::get('/inbox', [\App\Http\Controllers\Admin\WhatsAppChatController::class, 'inbox'])->name('inbox');
            Route::post('/{chat}/messages', [\App\Http\Controllers\Admin\WhatsAppChatController::class, 'send'])->name('send');
            Route::post('/{chat}/resume', [\App\Http\Controllers\Admin\WhatsAppChatController::class, 'resume'])->name('resume');
            Route::post('/{chat}/pause', [\App\Http\Controllers\Admin\WhatsAppChatController::class, 'pause'])->name('pause');
        });

    // Bot stats (failures, cost per model, workload)
    Route::get('whatsapp-stats', [\App\Http\Controllers\Admin\WhatsAppStatsController::class, 'index'])
        ->middleware(['role:admin'])
        ->name('whatsapp-stats.index');

    // Leads from private chats (interest saved by the bot)
    Route::prefix('whatsapp-leads')
        ->middleware(['role:admin'])
        ->name('whatsapp-leads.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WhatsAppLeadController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\WhatsAppLeadController::class, 'export'])->name('export');
            Route::patch('/{lead}', [\App\Http\Controllers\Admin\WhatsAppLeadController::class, 'update'])->name('update');
        });

    // Review of bot replies (student ratings, failures) -> approved answers
    Route::prefix('whatsapp-review')
        ->middleware(['role:admin'])
        ->name('whatsapp-review.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WhatsAppReviewController::class, 'index'])->name('index');
            Route::post('/{run}/correct', [\App\Http\Controllers\Admin\WhatsAppReviewController::class, 'correct'])->name('correct');
            Route::post('/{run}/mark', [\App\Http\Controllers\Admin\WhatsAppReviewController::class, 'mark'])->name('mark');
        });

    // WhatsApp Messages Routes
    Route::prefix('whatsapp-messages')
        ->middleware(['role:admin'])
        ->name('whatsapp-messages.')
        ->group(function () {
            Route::get('/', [WhatsAppMessageController::class, 'index'])->name('index');
            Route::get('/send', [WhatsAppMessageController::class, 'create'])->name('create');
            Route::get('/search-students', [WhatsAppMessageController::class, 'searchStudents'])->name('search-students');
            Route::post('/send', [WhatsAppMessageController::class, 'send'])->name('send');
            Route::post('/broadcast', [WhatsAppMessageController::class, 'broadcast'])->name('broadcast');
            Route::get('/broadcast/students-count', [WhatsAppMessageController::class, 'getStudentsCount'])->name('broadcast.students-count');
            Route::post('/{message}/retry', [WhatsAppMessageController::class, 'retry'])->name('retry');
            Route::get('/{message}', [WhatsAppMessageController::class, 'show'])->name('show');
        });

    // Evolution API Routes
    Route::prefix('evolution-api')
        ->middleware(['role:admin'])
        ->name('evolution-api.')
        ->group(function () {
            Route::get('settings', [EvolutionSettingsController::class, 'index'])->name('settings.index');
            Route::post('settings', [EvolutionSettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/test-connection', [EvolutionSettingsController::class, 'testConnection'])->name('settings.test-connection');

            Route::get('instances', [EvolutionInstanceController::class, 'index'])->name('instances.index');
            Route::post('instances', [EvolutionInstanceController::class, 'store'])->name('instances.store');
            Route::post('instances/test-connection', [EvolutionInstanceController::class, 'testConnection'])->name('instances.test-connection');
            Route::post('instances/sync', [EvolutionInstanceController::class, 'sync'])->name('instances.sync');
            Route::post('instances/register-manual', [EvolutionInstanceController::class, 'registerManual'])->name('instances.register-manual');
            Route::post('instances/register-bulk', [EvolutionInstanceController::class, 'registerBulk'])->name('instances.register-bulk');
            Route::get('instances/{instanceName}/connect', [EvolutionInstanceController::class, 'connect'])->name('instances.connect');
            Route::get('instances/{instanceName}/qr', [EvolutionInstanceController::class, 'fetchQr'])->name('instances.qr');
            Route::get('instances/{instanceName}/status', [EvolutionInstanceController::class, 'status'])->name('instances.status');
            Route::post('instances/{instanceName}/set-default', [EvolutionInstanceController::class, 'setDefault'])->name('instances.set-default');
            Route::post('instances/{instanceName}/toggle-rotation', [EvolutionInstanceController::class, 'toggleRotation'])->name('instances.toggle-rotation');
            Route::post('instances/{instanceName}/restart', [EvolutionInstanceController::class, 'restart'])->name('instances.restart');
            Route::post('instances/{instanceName}/logout', [EvolutionInstanceController::class, 'logout'])->name('instances.logout');
            Route::delete('instances/{instanceName}', [EvolutionInstanceController::class, 'destroy'])->name('instances.destroy');
            // Allow spaces and special chars in Evolution instance names
            Route::pattern('instanceName', '[^/]+');

            Route::get('send/text', [EvolutionSendController::class, 'textForm'])->name('send.text');
            Route::post('send/text', [EvolutionSendController::class, 'sendText'])->name('send.text.store');
            Route::get('send/media', [EvolutionSendController::class, 'mediaForm'])->name('send.media');
            Route::post('send/media', [EvolutionSendController::class, 'sendMedia'])->name('send.media.store');
            Route::get('send/advanced/{type}', [EvolutionSendController::class, 'advancedForm'])->name('send.advanced');
            Route::post('send/advanced/{type}', [EvolutionSendController::class, 'sendAdvanced'])->name('send.advanced.store');
            Route::get('messages', [EvolutionSendController::class, 'messagesIndex'])->name('messages.index');

            Route::get('webhook', [EvolutionWebhookAdminController::class, 'index'])->name('webhook.index');
            Route::post('webhook/save-url', [EvolutionWebhookAdminController::class, 'saveUrl'])->name('webhook.save-url');
            Route::post('webhook/activate', [EvolutionWebhookAdminController::class, 'activate'])->name('webhook.activate');
        });

    // Bot Knowledge Base Routes (Phase 3)
    Route::prefix('bot-knowledge')
        ->middleware(['role:admin'])
        ->name('bot-knowledge.')
        ->group(function () {
            Route::resource('domains', \App\Http\Controllers\Admin\BotDomainController::class)->except(['show']);
            Route::post('domains/{domain}/toggle-active', [\App\Http\Controllers\Admin\BotDomainController::class, 'toggleActive'])->name('domains.toggle-active');

            Route::resource('topics', \App\Http\Controllers\Admin\BotTopicController::class)->except(['show']);
            Route::post('topics/{topic}/toggle-active', [\App\Http\Controllers\Admin\BotTopicController::class, 'toggleActive'])->name('topics.toggle-active');

            Route::resource('marketing-facts', \App\Http\Controllers\Admin\BotMarketingFactController::class)->except(['show']);
            Route::resource('approved-answers', \App\Http\Controllers\Admin\BotApprovedAnswerController::class)->except(['show']);
            Route::post('approved-answers/{approvedAnswer}/toggle-active', [\App\Http\Controllers\Admin\BotApprovedAnswerController::class, 'toggleActive'])->name('approved-answers.toggle-active');
            Route::post('approved-answers/{approvedAnswer}/reindex', [\App\Http\Controllers\Admin\BotApprovedAnswerController::class, 'reindex'])->name('approved-answers.reindex');
            Route::post('marketing-facts/{marketingFact}/toggle-active', [\App\Http\Controllers\Admin\BotMarketingFactController::class, 'toggleActive'])->name('marketing-facts.toggle-active');

            Route::resource('documents', \App\Http\Controllers\Admin\BotKnowledgeDocumentController::class)->except(['show', 'edit', 'update']);
            Route::post('documents/{document}/reprocess', [\App\Http\Controllers\Admin\BotKnowledgeDocumentController::class, 'reprocess'])->name('documents.reprocess');

            Route::get('sources/preview', [\App\Http\Controllers\Admin\BotKnowledgeSourceController::class, 'previewForm'])->name('sources.preview-form');
            Route::post('sources/preview', [\App\Http\Controllers\Admin\BotKnowledgeSourceController::class, 'preview'])->name('sources.preview');
            Route::resource('sources', \App\Http\Controllers\Admin\BotKnowledgeSourceController::class);
            Route::post('sources/{source}/sync', [\App\Http\Controllers\Admin\BotKnowledgeSourceController::class, 'sync'])->name('sources.sync');
            Route::post('sources/{source}/sync-now', [\App\Http\Controllers\Admin\BotKnowledgeSourceController::class, 'syncSync'])->name('sources.sync-now');
        });

});
