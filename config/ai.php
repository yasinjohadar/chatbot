<?php

// The keys and models saved in the admin panel live in the database (system_settings) and are added
// to this config when the app boots: see AppServiceProvider and AiPanelConfigService::applyToRuntime().
return require __DIR__.'/ai.defaults.php';
