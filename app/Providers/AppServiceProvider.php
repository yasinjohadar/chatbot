<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use App\Services\Ai\AiPanelConfigService;
use App\Services\SiteSettingsService;
use App\Services\BackupSettingsService;
use App\Services\StorageSettingsService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // إعدادات الموقع (تواصل وسوشيال) متاحة لجميع الـ views
        // Guarded: artisan must still boot without a reachable database
        // (Docker image build, or a container starting before MySQL is ready).
        try {
            if (Schema::hasTable('system_settings')) {
                // Keys and models saved in the admin panel.
                app(AiPanelConfigService::class)->applyToRuntime();
                View::share('siteSettings', app(SiteSettingsService::class)->getSettings());
                app(BackupSettingsService::class)->initializeDefaults();
                app(StorageSettingsService::class)->initializeDefaults();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // تسجيل PermissionServiceProvider
        $this->app->register(PermissionServiceProvider::class);
    }
}