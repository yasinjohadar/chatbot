<?php

namespace App\Ai\Tools;

final class DomainAllowList
{
    /**
     * An empty list allows every domain. "example.com" also allows its subdomains.
     *
     * @param  string[]  $domains
     */
    public static function allows(array $domains, string $url): bool
    {
        if ($domains === []) {
            return true;
        }

        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        foreach ($domains as $domain) {
            $domain = mb_strtolower(trim(preg_replace('#^https?://#', '', $domain) ?? $domain, '/ '));
            if ($domain !== '' && ($host === $domain || str_ends_with($host, '.'.$domain))) {
                return true;
            }
        }

        return false;
    }

    /** Block fetching internal addresses (SSRF) when the web is open. */
    public static function isPrivateHost(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '' || in_array(mb_strtolower($host), ['localhost'], true)) {
            return true;
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
