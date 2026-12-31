<?php

namespace App\Services\WhatsApp\AutoResponder;

/**
 * Which registry models may answer WhatsApp messages, and which one is selected.
 *
 * The admin picks one model (any provider, Claude included) in the WhatsApp settings;
 * an empty, deleted or disabled selection falls back to the general chat model.
 */
final class ReplyModelResolver
{
    /** Providers that run without an API key. */
    private const KEYLESS_PROVIDERS = ['ollama'];

    /** Active registry entries that can hold a conversation. */
    public static function candidates(array $registry): array
    {
        return array_values(array_filter($registry, fn ($entry) => is_array($entry)
            && ($entry['is_active'] ?? true) === true
            && array_intersect(['chat', 'text'], (array) ($entry['capabilities'] ?? [])) !== []));
    }

    /** The selected entry, or null when nothing (usable) is selected. */
    public static function find(array $registry, ?string $id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }

        foreach (self::candidates($registry) as $entry) {
            if (($entry['id'] ?? null) === $id) {
                return $entry;
            }
        }

        return null;
    }

    public static function providerHasKey(array $providers, string $provider): bool
    {
        return in_array($provider, self::KEYLESS_PROVIDERS, true)
            || filled($providers[$provider]['key'] ?? null);
    }
}
