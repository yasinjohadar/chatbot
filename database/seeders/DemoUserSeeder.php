<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\DemoLogin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the admin account pre-filled on the login page when DemoLogin is enabled.
 * In production, turning DemoLogin off deactivates that account on the next deploy / restart.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $demo = DemoLogin::credentials();

        if ($demo === null) {
            if (app()->isProduction()) {
                $this->setActive((string) config('app.demo_login.email'), false);
            }

            return;
        }

        // firstOrCreate: never touch an existing account that happens to use this email.
        $user = User::firstOrCreate(
            ['email' => $demo['email']],
            ['name' => DemoLogin::NAME, 'password' => $demo['password'], 'is_active' => true],
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('admin');
        } elseif ($user->name === DemoLogin::NAME) {
            // The login page shows this password, so the account must have it.
            if (! Hash::check($demo['password'], $user->password)) {
                $user->update(['password' => $demo['password']]);
            }
            if (app()->isProduction()) {
                $this->setActive($demo['email'], true);
            }
        }
    }

    private function setActive(string $email, bool $active): void
    {
        User::query()->where('email', $email)->where('name', DemoLogin::NAME)->update(['is_active' => $active]);
    }
}
