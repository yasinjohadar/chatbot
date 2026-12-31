<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiPanelConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class AISettingsController extends Controller
{
    public function __construct(
        protected AiPanelConfigService $panelConfig
    ) {}

    public function index(): Response
    {
        $this->panelConfig->ensurePanelFile();

        $panel = $this->panelConfig->readPanelForAdmin();
        $defaults = require config_path('ai.defaults.php');

        $supportedProviders = config('ai.supported_providers', []);

        // Only what the page shows: never send stored keys to the browser.
        $providers = [];
        foreach ($supportedProviders as $slug) {
            $cfg = array_merge(
                $defaults['providers'][$slug] ?? ['driver' => $slug],
                $panel['providers'][$slug] ?? []
            );
            $providers[] = [
                'slug' => $slug,
                'has_key' => ! empty($cfg['has_key']) || filled($defaults['providers'][$slug]['key'] ?? null),
                'has_url' => ! empty($defaults['providers'][$slug]['url']),
                'url' => (string) ($cfg['url'] ?? $defaults['providers'][$slug]['url'] ?? ''),
            ];
        }

        $models = [];
        foreach (array_keys(config('ai.capability_labels', [])) as $key) {
            $models[$key] = (string) ($panel['models'][$key] ?? $defaults['models'][$key] ?? '');
        }

        return Inertia::render('Ai/Settings', [
            'settings' => [
                'default' => (string) ($panel['default'] ?? $defaults['default'] ?? ''),
                'default_for_images' => (string) ($panel['default_for_images'] ?? $defaults['default_for_images'] ?? ''),
                'default_for_embeddings' => (string) ($panel['default_for_embeddings'] ?? $defaults['default_for_embeddings'] ?? ''),
                'default_for_audio' => (string) ($panel['default_for_audio'] ?? $defaults['default_for_audio'] ?? ''),
                'request_timeout' => (int) ($panel['request_timeout'] ?? $defaults['request_timeout'] ?? 300),
                'models' => (object) $models,
            ],
            'providers' => $providers,
            'providerLabels' => (object) config('ai.provider_labels', []),
            'capabilityLabels' => (object) config('ai.capability_labels', []),
            'panelExists' => $this->panelConfig->panelExists(),
            'panelPath' => $this->panelConfig->panelPath(),
        ]);
    }

    public function update(Request $request)
    {
        $supported = implode(',', config('ai.supported_providers', []));

        $validated = $request->validate([
            'default' => "required|string|in:{$supported}",
            'default_for_images' => "required|string|in:{$supported}",
            'default_for_audio' => "required|string|in:{$supported}",
            'default_for_embeddings' => "required|string|in:{$supported}",
            'request_timeout' => 'required|integer|min:30|max:600',
            'models.text' => 'required|string|max:191',
            'models.chat' => 'required|string|max:191',
            'models.structured' => 'required|string|max:191',
            'models.image' => 'required|string|max:191',
            'models.embeddings' => 'required|string|max:191',
            'models.audio' => 'required|string|max:191',
            'providers' => 'nullable|array',
            'providers.*.key' => 'nullable|string|max:500',
            'providers.*.url' => 'nullable|string|max:500',
        ]);

        try {
            $existing = $this->panelConfig->readPanel();

            $panel = array_replace_recursive($existing, [
                'default' => $validated['default'],
                'default_for_images' => $validated['default_for_images'],
                'default_for_audio' => $validated['default_for_audio'],
                'default_for_embeddings' => $validated['default_for_embeddings'],
                'request_timeout' => (int) $validated['request_timeout'],
                'models' => $validated['models'],
            ]);

            if (! empty($validated['providers'])) {
                $panel['providers'] = array_replace_recursive(
                    $existing['providers'] ?? [],
                    $validated['providers']
                );
            }

            $this->panelConfig->savePanel($panel);

            try {
                Artisan::call('config:clear');
            } catch (\Throwable $e) {
                Log::warning('AI settings config:clear failed: '.$e->getMessage());
            }

            return redirect()
                ->route('admin.ai.settings.index')
                ->with('success', 'تم حفظ إعدادات الذكاء الاصطناعي بنجاح.');
        } catch (\Exception $e) {
            Log::error('Error updating AI panel config: '.$e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'حدث خطأ أثناء حفظ الإعدادات: '.$e->getMessage())
                ->withInput();
        }
    }
}
