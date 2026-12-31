<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            AdminUserSeeder::class,
            DemoUserSeeder::class,
            AiSdkSettingsSeeder::class,
        ]);

        // Idempotent so db:seed can be re-run safely.
        if (! User::where('email', 'user@example.com')->exists()) {
            User::factory()->create([
                'name' => 'user',
                'email' => 'user@example.com',
            ]);
        }
    }
}
