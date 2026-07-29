<?php

namespace App\Services\BotKnowledge;

class HtmlTextExtractor
{
    public function extract(string $html, ?string $baseUrl = null): array
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $html) ?? $html;
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html) ?? $html;
        $html = preg_replace('/<noscript\b[^>]*>.*?<\/noscript>/is', ' ', $html) ?? $html;
        $html = preg_replace('/<!--.*?-->/s', ' ', $html) ?? $html;

        $title = null;
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $links = [];
        if ($baseUrl && preg_match_all('/<a\s[^>]*href=["\']([^"\']+)["\']/i', $html, $matches)) {
            foreach ($matches[1] as $href) {
                $absolute = $this->absolutizeUrl($href, $baseUrl);
                if ($absolute) {
                    $links[] = $absolute;
                }
            }
            $links = array_values(array_unique($links));
        }

        $text = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</li>', '</h1>', '</h2>', '</h3>'], "\n", $html));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;
        $text = trim($text);

        return [
            'title' => $title,
            'text' => $text,
            'links' => $links,
        ];
    }

    public function absolutizeUrl(string $href, string $baseUrl): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'javascript:')) {
            return null;
        }

        if (preg_match('#^https?://#i', $href)) {
            return $this->normalizeUrl($href);
        }

        $base = parse_url($baseUrl);
        if (! $base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');

        if (str_starts_with($href, '//')) {
            return $this->normalizeUrl($base['scheme'].':'.$href);
        }

        if (str_starts_with($href, '/')) {
            return $this->normalizeUrl($origin.$href);
        }

        $path = $base['path'] ?? '/';
        $dir = rtrim(str_replace('\\', '/', dirname($path)), '/');
        if ($dir === '' || $dir === '.') {
            $dir = '';
        }

        return $this->normalizeUrl($origin.$dir.'/'.$href);
    }

    public function normalizeUrl(string $url): string
    {
        $parts = parse_url($url);
        if (! $parts || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $path = $parts['path'] ?? '/';
        $path = preg_replace('#/\./#', '/', $path) ?? $path;
        // collapse /../
        $segments = [];
        foreach (explode('/', $path) as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $seg;
        }
        $path = '/'.implode('/', $segments);

        $normalized = strtolower($parts['scheme']).'://'.strtolower($parts['host']);
        if (! empty($parts['port'])) {
            $normalized .= ':'.$parts['port'];
        }
        $normalized .= $path;
        if (! empty($parts['query'])) {
            $normalized .= '?'.$parts['query'];
        }

        return rtrim($normalized, '#');
    }

    public function sameHost(string $url, string $rootUrl): bool
    {
        $a = parse_url($url);
        $b = parse_url($rootUrl);

        return isset($a['host'], $b['host']) && strcasecmp($a['host'], $b['host']) === 0;
    }
}
