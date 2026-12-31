<?php

namespace Database\Seeders;

use App\Models\AISetting;
use Illuminate\Database\Seeder;

/**
 * Safe to run on every deploy (the Docker image runs it right after migrations):
 * - syncs permissions/roles and makes sure the admin account exists (never resets its password)
 * - seeds AI SDK defaults only on a fresh database, so admin-panel changes are kept
 * - no factories (Faker is not installed in production)
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            AdminUserSeeder::class,
            DemoUserSeeder::class,
        ]);

        if (AISetting::query()->doesntExist()) {
            $this->call(AiSdkSettingsSeeder::class);
        }
    }
}
