<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        if (Schema::hasTable('system_settings')) {
            View::share('siteSettings', app(SiteSettingsService::class)->getSettings());
            app(BackupSettingsService::class)->initializeDefaults();
            app(StorageSettingsService::class)->initializeDefaults();
        }

        // تسجيل PermissionServiceProvider
        $this->app->register(PermissionServiceProvider::class);
    }
}