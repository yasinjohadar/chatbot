<?php

use App\Services\Ai\AiPanelConfigService;

$defaults = require __DIR__.'/ai.defaults.php';

// Admin-managed overrides (keys, models) — stored under storage/ (shared volume in Docker).
$panelPath = AiPanelConfigService::panelFilePath();
$panel = is_file($panelPath)
    ? require $panelPath
    : [];

$merged = array_replace_recursive($defaults, $panel);

if (! empty($merged['providers'])) {
    $merged['providers'] = AiPanelConfigService::withDefaultKeys(
        AiPanelConfigService::decryptProviderKeys($merged['providers']),
        $defaults['providers'] ?? [],
    );
}

return $merged;
