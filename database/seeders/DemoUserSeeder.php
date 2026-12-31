<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\DemoLogin;
use Illuminate\Database\Seeder;

/** Creates the admin account pre-filled on the login page. Does nothing unless DemoLogin is enabled. */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $demo = DemoLogin::credentials();

        if ($demo === null) {
            return;
        }

        // firstOrCreate: never touch an existing account that happens to use this email.
        $user = User::firstOrCreate(
            ['email' => $demo['email']],
            ['name' => 'حساب تجريبي', 'password' => $demo['password'], 'is_active' => true],
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('admin');
        }
    }
}
