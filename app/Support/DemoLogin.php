<?php

namespace App\Support;

/**
 * Demo admin account that the login page pre-fills for trying the panel out.
 *
 * Outside production: pre-filled for everyone when LOGIN_DEMO_AUTOFILL is on.
 * In production: only for whoever opens /login?demo=<LOGIN_DEMO_KEY>, and only when a long key
 * and a non-default password are set (the default password is public in the repository).
 */
class DemoLogin
{
    public const PUBLIC_PASSWORD = 'Demo-Chat-2026';

    private const MIN_SECRET_LENGTH = 20;

    public static function enabled(): bool
    {
        if (! config('app.demo_login.enabled')) {
            return false;
        }

        if (! app()->isProduction()) {
            return true;
        }

        $password = (string) config('app.demo_login.password');

        return strlen((string) config('app.demo_login.key')) >= self::MIN_SECRET_LENGTH
            && strlen($password) >= self::MIN_SECRET_LENGTH
            && $password !== self::PUBLIC_PASSWORD;
    }

    /**
     * The account itself, for the seeder. Never send this to a page: use credentialsFor().
     *
     * @return array{email: string, password: string}|null
     */
    public static function account(): ?array
    {
        return self::enabled()
            ? ['email' => config('app.demo_login.email'), 'password' => config('app.demo_login.password')]
            : null;
    }

    /**
     * What the login page may pre-fill for a visitor who sent this key (?demo=...).
     *
     * @return array{email: string, password: string}|null
     */
    public static function credentialsFor(mixed $key): ?array
    {
        if (app()->isProduction()
            && ! (is_string($key) && hash_equals((string) config('app.demo_login.key'), $key))) {
            return null;
        }

        return self::account();
    }
}
