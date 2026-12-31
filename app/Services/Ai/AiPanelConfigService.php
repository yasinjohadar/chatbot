<?php

namespace App\Services\Ai;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AiPanelConfigService
{
    public const ENCRYPTED_PREFIX = 'enc:';

    public function panelPath(): string
    {
        return self::panelFilePath();
    }

    /**
     * Admin-managed AI config (keys, models) lives under storage/ so it is shared by the
     * web, Horizon and scheduler containers and survives redeploys (persistent volume).
     * A legacy config/ai-panel.php is copied over once so existing installs keep their keys.
     */
    public static function panelFilePath(): string
    {
        $path = storage_path('app/ai-panel.php');

        if (! is_file($path)) {
            $legacy = config_path('ai-panel.php');
            if (is_file($legacy)) {
                @mkdir(dirname($path), 0775, true);
                @copy($legacy, $path);
            }
        }

        return $path;
    }

    public function panelExists(): bool
    {
        return is_file($this->panelPath());
    }

    public function readPanel(): array
    {
        if (! $this->panelExists()) {
            return [];
        }

        $panel = require $this->panelPath();

        return is_array($panel) ? $panel : [];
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

        $this->writePanelFile($panel);
    }

    public function ensurePanelFile(): void
    {
        if ($this->panelExists()) {
            return;
        }

        $example = config_path('ai-panel.example.php');
        if (is_file($example)) {
            File::copy($example, $this->panelPath());

            return;
        }

        $this->writePanelFile([]);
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
     * Always read registry from the panel file (merged with defaults),
     * never from the possibly-stale config() repository / config cache / OPcache.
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

    protected function writePanelFile(array $panel): void
    {
        // Keep registry list order stable; only normalize associative keys for readability.
        if (isset($panel['registry']) && is_array($panel['registry'])) {
            $panel['registry'] = array_values($panel['registry']);
        }

        $export = var_export($this->normalizePanelForExport($panel), true);
        $content = "<?php\n\nreturn {$export};\n";

        File::ensureDirectoryExists(dirname($this->panelPath()));
        File::put($this->panelPath(), $content);

        $this->invalidatePanelCaches();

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

    /**
     * Sort associative arrays for stable diffs, without re-indexing list values.
     */
    protected function normalizePanelForExport(array $panel): array
    {
        ksort($panel);

        foreach ($panel as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            if ($key === 'registry') {
                $panel[$key] = array_map(function ($entry) {
                    if (! is_array($entry)) {
                        return $entry;
                    }
                    ksort($entry);
                    foreach (['capabilities', 'is_default'] as $listKey) {
                        if (isset($entry[$listKey]) && is_array($entry[$listKey])) {
                            $entry[$listKey] = array_values($entry[$listKey]);
                        }
                    }

                    return $entry;
                }, array_values($value));

                continue;
            }

            if ($this->isListArray($value)) {
                $panel[$key] = array_values($value);
            } else {
                $panel[$key] = Arr::sortRecursive($value);
            }
        }

        return $panel;
    }

    protected function isListArray(array $array): bool
    {
        if ($array === []) {
            return true;
        }

        return array_keys($array) === range(0, count($array) - 1);
    }

    /**
     * Force PHP/Laravel to re-read ai-panel.php after writes.
     */
    public function invalidatePanelCaches(): void
    {
        $path = $this->panelPath();

        if (function_exists('opcache_invalidate') && is_file($path)) {
            @opcache_invalidate($path, true);
        }

        clearstatcache(true, $path);

        // Refresh in-memory config for the rest of this request / worker.
        try {
            config(['ai' => $this->mergedConfig()]);
        } catch (\Throwable) {
            // ignore during early bootstrap
        }
    }
}
