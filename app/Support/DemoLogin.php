<?php

namespace App\Support;

/**
 * Demo account that the login page pre-fills for trying the panel out.
 * Never active in production, whatever LOGIN_DEMO_AUTOFILL says: its password is public.
 */
class DemoLogin
{
    public static function enabled(): bool
    {
        return (bool) config('app.demo_login.enabled') && ! app()->isProduction();
    }

    /** @return array{email: string, password: string}|null */
    public static function credentials(): ?array
    {
        return self::enabled()
            ? ['email' => config('app.demo_login.email'), 'password' => config('app.demo_login.password')]
            : null;
    }
}
