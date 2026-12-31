<?php

namespace App\Support;

use App\Models\User;

/**
 * Demo admin account that the login page pre-fills for trying the panel out.
 * Controlled only by LOGIN_DEMO_AUTOFILL, in every environment: while it is on, anyone who
 * opens the login page can sign in as this admin.
 */
class DemoLogin
{
    /** Marks the account DemoUserSeeder created, so a real account using the demo email is never touched. */
    public const NAME = 'حساب تجريبي';

    public static function enabled(): bool
    {
        return (bool) config('app.demo_login.enabled') && filled(config('app.demo_login.password'));
    }

    /** @return array{email: string, password: string}|null */
    public static function credentials(): ?array
    {
        return self::enabled()
            ? ['email' => config('app.demo_login.email'), 'password' => config('app.demo_login.password')]
            : null;
    }

    /** The account the quick login button signs in to. */
    public static function user(): ?User
    {
        return self::enabled()
            ? User::query()->where('email', config('app.demo_login.email'))->where('name', self::NAME)->where('is_active', true)->first()
            : null;
    }
}
