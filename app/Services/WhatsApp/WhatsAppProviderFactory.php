<?php

namespace App\Services\WhatsApp;

use App\Services\WhatsApp\Providers\EvolutionApiProvider;
use InvalidArgumentException;

class WhatsAppProviderFactory
{
    /**
     * Create WhatsApp provider instance (Evolution only).
     *
     * @param  string  $provider
     * @param  array  $config
     */
    public static function create(string $provider, array $config): WhatsAppProviderService
    {
        return match ($provider) {
            'evolution' => new EvolutionApiProvider($config),
            default => throw new InvalidArgumentException("Unsupported WhatsApp provider: {$provider}. Only 'evolution' is supported."),
        };
    }

    /**
     * Get available providers
     */
    public static function getAvailableProviders(): array
    {
        return [
            'evolution' => 'Evolution API',
        ];
    }
}
