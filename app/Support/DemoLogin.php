<?php

namespace App\Support;

/**
 * Demo admin account that the login page pre-fills for trying the panel out.
 * Controlled only by LOGIN_DEMO_AUTOFILL, in every environment: while it is on, anyone who
 * opens the login page can sign in as this admin.
 */
class DemoLogin
{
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
}
