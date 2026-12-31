<?php

namespace App\Services\Ai;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class AiPanelConfigService
{
    public const ENCRYPTED_PREFIX = 'enc:';

    /** Where the panel lives in system_settings: the admin's AI keys (encrypted), models and defaults. */
    private const SETTING_KEY = 'panel';

    private const SETTING_GROUP = 'ai_panel';

    public function panelExists(): bool
    {
        return $this->storedPanel() !== null;
    }

    public function readPanel(): array
    {
        return $this->storedPanel() ?? [];
    }

    private function storedPanel(): ?array
    {
        $json = SystemSetting::byKey(self::SETTING_KEY)->ofGroup(self::SETTING_GROUP)->value('value');
        $panel = $json === null ? null : json_decode((string) $json, true);

        return is_array($panel) ? $panel : null;
    }

    private function storePanel(array $panel): void
    {
        if (isset($panel['registry']) && is_array($panel['registry'])) {
            $panel['registry'] = array_values($panel['registry']);
        }

        SystemSetting::set(
            self::SETTING_KEY,
            json_encode($panel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
            'json',
            self::SETTING_GROUP,
        );
    }

    /**
     * Moves the panel of older versions (a PHP file) into the database. Never replaces a panel that is
     * already there. The first file that exists wins; the files are left in place and no longer read.
     *
     * @param  list<string>  $paths
     */
    public function importLegacyFile(array $paths): bool
    {
        if ($this->panelExists()) {
            return false;
        }

        foreach ($paths as $path) {
            $panel = is_file($path) ? require $path : null;
            if (is_array($panel)) {
                // Also encrypts a key that was written into the file by hand.
                $panel['providers'] = $this->prepareProvidersForStorage($panel['providers'] ?? [], []);
                $this->storePanel($panel);

                return true;
            }
        }

        return false;
    }

    public function readPanelForAdmin(): array
    {
        $panel = $this->readPanel();

        if (! empty($panel['providers'])) {
            foreach ($panel['providers'] as $slug => $config) {
                if (! empty($config['key']) && str_starts_with((string) $config['key'], self::ENCRYPTED_PREFIX)) {
                    $panel['providers'][$slug]['key'] = '';
                    $panel['providers'][$slug]['has_key'] = true;
                }
            }
        }

        return $panel;
    }

    public function savePanel(array $panel): void
    {
        if (! empty($panel['providers'])) {
            $existing = $this->readPanel();
            $panel['providers'] = $this->prepareProvidersForStorage(
                $panel['providers'],
                $existing['providers'] ?? []
            );
        }

        $this->storePanel($panel);
        $this->afterPanelChange();
    }

    /** Starts a new install with the example models. */
    public function ensurePanel(): void
    {
        if (! $this->panelExists()) {
            $this->storePanel(require config_path('ai-panel.example.php'));
        }
    }

    public function mergedConfig(): array
    {
        $defaults = require config_path('ai.defaults.php');
        $panel = $this->readPanel();
        $merged = array_replace_recursive($defaults, $panel);

        if (! empty($merged['providers'])) {
            $merged['providers'] = self::withDefaultKeys(self::decryptProviderKeys($merged['providers']), $defaults['providers'] ?? []);
        }

        return $merged;
    }

    /** A key saved in the panel wins; without one, the environment variable (OPENAI_API_KEY, ...) is used. */
    public static function withDefaultKeys(array $providers, array $defaults): array
    {
        foreach ($defaults as $slug => $config) {
            if (blank($providers[$slug]['key'] ?? null) && filled($config['key'] ?? null)) {
                $providers[$slug]['key'] = $config['key'];
            }
        }

        return $providers;
    }

    /**
     * Always read registry from the saved panel (merged with defaults),
     * never from the possibly-stale config() repository of a long-running process.
     */
    public function registry(): array
    {
        $registry = $this->mergedConfig()['registry'] ?? [];

        return array_values(is_array($registry) ? $registry : []);
    }

    public function activeRegistry(): array
    {
        return array_values(array_filter(
            $this->registry(),
            fn (array $model) => ($model['is_active'] ?? true) === true
        ));
    }

    public function findRegistryModel(string $id): ?array
    {
        foreach ($this->registry() as $model) {
            if (($model['id'] ?? '') === $id) {
                return $model;
            }
        }

        return null;
    }

    public function findRegistryByProviderAndKey(string $provider, string $modelKey): ?array
    {
        foreach ($this->registry() as $model) {
            if (($model['provider'] ?? '') === $provider
                && ($model['model_key'] ?? '') === $modelKey) {
                return $model;
            }
        }

        return null;
    }

    public function registryHasProviderModel(string $provider, string $modelKey, ?string $exceptId = null): bool
    {
        $existing = $this->findRegistryByProviderAndKey($provider, $modelKey);

        if (! $existing) {
            return false;
        }

        return $exceptId === null || ($existing['id'] ?? '') !== $exceptId;
    }

    public function addRegistryModel(array $data): string
    {
        $panel = $this->readPanel();
        $registry = $panel['registry'] ?? [];

        $id = $data['id'] ?? $this->generateModelId($data['provider'], $data['model_key'], $registry);
        $entry = [
            'id' => $id,
            'name' => $data['name'],
            'provider' => $data['provider'],
            'model_key' => $data['model_key'],
            'capabilities' => array_values($data['capabilities'] ?? []),
            'is_default' => array_values($data['is_default'] ?? []),
            'is_active' => (bool) ($data['is_active'] ?? true),
            ...self::priceFields($data),
        ];

        $registry = $this->upsertRegistryEntry($registry, $entry);
        $panel['registry'] = $registry;
        $panel = $this->syncModelDefaults($panel);

        $this->savePanel($panel);

        return $id;
    }

    public function updateRegistryModel(string $id, array $data): void
    {
        $panel = $this->readPanel();
        $registry = $panel['registry'] ?? [];
        $found = false;

        foreach ($registry as $index => $model) {
            if (($model['id'] ?? '') !== $id) {
                continue;
            }

            $registry[$index] = [
                'id' => $id,
                'name' => $data['name'],
                'provider' => $data['provider'],
                'model_key' => $data['model_key'],
                'capabilities' => array_values($data['capabilities'] ?? []),
                'is_default' => array_values($data['is_default'] ?? []),
                'is_active' => (bool) ($data['is_active'] ?? true),
                ...self::priceFields($data),
            ];
            $found = true;
            break;
        }

        if (! $found) {
            throw new \InvalidArgumentException("Model [{$id}] not found in registry.");
        }

        $panel['registry'] = $registry;
        $panel = $this->syncModelDefaults($panel);
        $this->savePanel($panel);
    }

    public function deleteRegistryModel(string $id): void
    {
        $panel = $this->readPanel();
        $panel['registry'] = array_values(array_filter(
            $panel['registry'] ?? [],
            fn (array $model) => ($model['id'] ?? '') !== $id
        ));
        $panel = $this->syncModelDefaults($panel);
        $this->savePanel($panel);
    }

    public function importFromCatalog(string $provider, string $modelKey): ?string
    {
        $catalog = config('ai-catalog.'.$provider, []);
        foreach ($catalog as $item) {
            if (($item['model_key'] ?? '') !== $modelKey) {
                continue;
            }

            return $this->addRegistryModel([
                'name' => $item['name'],
                'provider' => $provider,
                'model_key' => $modelKey,
                'capabilities' => $item['capabilities'] ?? [],
                'is_active' => true,
                ...($item['prices'] ?? []),
            ]);
        }

        return null;
    }

    /** Optional prices (USD per 1M tokens) kept on a registry entry, for the bot stats cost estimate. */
    public const PRICE_FIELDS = ['price_input', 'price_output', 'price_cache_read', 'price_cache_write'];

    /** @return array<string, float> only the prices that were given */
    public static function priceFields(array $data): array
    {
        $prices = [];
        foreach (self::PRICE_FIELDS as $field) {
            if (isset($data[$field]) && $data[$field] !== '' && is_numeric($data[$field])) {
                $prices[$field] = (float) $data[$field];
            }
        }

        return $prices;
    }

    public function catalogForProvider(string $provider): array
    {
        return config('ai-catalog.'.$provider, []);
    }

    public static function decryptProviderKeys(array $providers): array
    {
        foreach ($providers as $slug => $config) {
            if (! is_array($config)) {
                continue;
            }

            $key = $config['key'] ?? null;
            if (filled($key) && str_starts_with((string) $key, self::ENCRYPTED_PREFIX)) {
                try {
                    $providers[$slug]['key'] = Crypt::decryptString(substr((string) $key, strlen(self::ENCRYPTED_PREFIX)));
                } catch (\Throwable) {
                    $providers[$slug]['key'] = null;
                }
            }
        }

        return $providers;
    }

    protected function prepareProvidersForStorage(array $incoming, array $existing): array
    {
        $stored = [];

        foreach ($incoming as $slug => $config) {
            if (! is_array($config)) {
                continue;
            }

            $key = trim((string) ($config['key'] ?? ''));
            $previous = $existing[$slug]['key'] ?? null;

            if ($key === '' && filled($previous)) {
                $stored[$slug] = array_merge($config, ['key' => $previous]);
            } elseif ($key !== '') {
                // Don't double-encrypt keys that are already stored as enc:...
                if (str_starts_with($key, self::ENCRYPTED_PREFIX)) {
                    $stored[$slug] = array_merge($config, ['key' => $key]);
                } else {
                    $stored[$slug] = array_merge($config, [
                        'key' => self::ENCRYPTED_PREFIX.Crypt::encryptString($key),
                    ]);
                }
            } else {
                $stored[$slug] = array_merge($config, ['key' => null]);
            }

            unset($stored[$slug]['has_key']);
        }

        return $stored;
    }

    protected function syncModelDefaults(array $panel): array
    {
        $fileDefaults = require config_path('ai.defaults.php');
        $models = array_merge($fileDefaults['models'] ?? [], $panel['models'] ?? []);

        foreach ($panel['registry'] ?? [] as $entry) {
            if (! ($entry['is_active'] ?? true)) {
                continue;
            }

            foreach ($entry['is_default'] ?? [] as $capability) {
                $models[$capability] = $entry['model_key'];

                if (in_array($capability, ['text', 'chat', 'structured'], true)) {
                    $panel['default'] = $entry['provider'];
                }
                if ($capability === 'image') {
                    $panel['default_for_images'] = $entry['provider'];
                }
                if ($capability === 'embeddings') {
                    $panel['default_for_embeddings'] = $entry['provider'];
                }
                if ($capability === 'audio') {
                    $panel['default_for_audio'] = $entry['provider'];
                }
            }
        }

        $panel['models'] = $models;

        return $panel;
    }

    protected function upsertRegistryEntry(array $registry, array $entry): array
    {
        foreach ($registry as $index => $model) {
            if (($model['id'] ?? '') === $entry['id']) {
                $registry[$index] = $entry;

                return $registry;
            }
        }

        $registry[] = $entry;

        return $registry;
    }

    protected function generateModelId(string $provider, string $modelKey, array $registry = []): string
    {
        $base = Str::slug($provider.'-'.$modelKey);
        $ids = array_column($registry, 'id');
        $id = $base;
        $suffix = 1;

        while (in_array($id, $ids, true)) {
            $id = $base.'-'.$suffix;
            $suffix++;
        }

        return $id;
    }

    private function afterPanelChange(): void
    {
        $this->applyToRuntime();

        // Long-running queue workers (Horizon, possibly in another container) keep the config
        // they booted with; ask them to restart gracefully so they pick up the new keys/models.
        try {
            \Illuminate\Support\Facades\Artisan::call('queue:restart');
        } catch (\Throwable) {
            // non-fatal
        }

        // Knowledge added before the key existed (or with another embeddings model) becomes searchable.
        // Delayed so the restarted workers read the new configuration.
        try {
            \App\Jobs\EmbedKnowledgeChunksJob::dispatch()->delay(now()->addMinute());
        } catch (\Throwable) {
            // non-fatal: the hourly schedule retries
        }
    }

    /** Puts the saved panel into config('ai'): on every boot, and again after a change. */
    public function applyToRuntime(): void
    {
        config(['ai' => array_merge((array) config('ai', []), $this->mergedConfig())]);
    }
}
