<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\DemoLogin;
use Illuminate\Database\Seeder;

/**
 * Creates the admin account pre-filled on the login page when DemoLogin is enabled.
 * In production, turning DemoLogin off deactivates that account on the next deploy / restart.
 */
class DemoUserSeeder extends Seeder
{
    /** Marks accounts created here, so a real account using the demo email is never touched. */
    private const NAME = 'حساب تجريبي';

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
            ['name' => self::NAME, 'password' => $demo['password'], 'is_active' => true],
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('admin');
        } elseif (app()->isProduction()) {
            $this->setActive($demo['email'], true);
        }
    }

    private function setActive(string $email, bool $active): void
    {
        User::query()->where('email', $email)->where('name', self::NAME)->update(['is_active' => $active]);
    }
}
