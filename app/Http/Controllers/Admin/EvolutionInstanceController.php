<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvolutionInstance;
use App\Services\WhatsApp\Evolution\EvolutionApiException;
use App\Services\WhatsApp\Evolution\EvolutionService;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class EvolutionInstanceController extends Controller
{
    public function __construct(
        private EvolutionService $evolutionService,
        private WhatsAppSettingsService $settingsService,
    ) {}

    public function index(): Response
    {
        $settings = $this->settingsService->getSettings();
        $instances = EvolutionInstance::orderByDesc('is_default')
            ->orderByDesc('is_manual')
            ->orderBy('instance_name')
            ->get();

        return Inertia::render('Evolution/Instances/Index', [
            'instances' => $instances->map(fn (EvolutionInstance $i) => [
                'id' => $i->id,
                'instance_name' => $i->instance_name,
                'label' => $i->label,
                'custom_credentials' => $i->hasCustomCredentials(),
                'connected' => $i->isConnected(),
                'connection_status' => $i->connection_status,
                'phone_number' => $i->phone_number,
                'rotation_enabled' => (bool) $i->rotation_enabled,
                'is_default' => (bool) $i->is_default,
            ])->values(),
            'baseUrl' => $settings['evolution_base_url'] ?? '',
            'hasApiKey' => ($settings['evolution_api_key'] ?? '') !== '',
            'error' => null,
            'rotationPoolCount' => EvolutionInstance::rotationPoolCount(),
            'defaultInstanceName' => $settings['evolution_instance_name'] ?? '',
            'connectedCount' => $instances->filter(fn ($i) => $i->isConnected())->count(),
        ]);
    }

    public function testConnection(Request $request): JsonResponse
    {
        $request->validate([
            'evolution_base_url' => ['nullable', 'string', 'max:500'],
            'evolution_api_key' => ['nullable', 'string', 'max:500'],
            'instance_name' => ['required', 'string', 'max:150'],
        ]);

        $existing = $this->settingsService->getSettings();
        $baseUrl = trim((string) ($request->input('evolution_base_url') ?: ($existing['evolution_base_url'] ?? '')));
        $config = [
            'base_url' => rtrim($baseUrl, '/'),
            'api_key' => $request->input('evolution_api_key') ?: ($existing['evolution_api_key'] ?? ''),
            'instance_name' => trim((string) $request->input('instance_name')),
        ];

        $provider = \App\Services\WhatsApp\WhatsAppProviderFactory::create('evolution', $config);

        return response()->json($provider->testConnection());
    }

    public function saveConnection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'evolution_base_url' => ['required', 'string', 'max:500', 'regex:/^https?:\\/\\//i'],
            'evolution_api_key' => ['nullable', 'string', 'max:500'],
        ], [
            'evolution_base_url.regex' => 'رابط Evolution API يجب أن يبدأ بـ http:// أو https://',
        ]);

        $existing = $this->settingsService->getSettings();
        if (empty($validated['evolution_api_key'])) {
            $validated['evolution_api_key'] = $existing['evolution_api_key'] ?? '';
        }

        $this->settingsService->updateSettings([
            'evolution_base_url' => rtrim(trim($validated['evolution_base_url']), '/'),
            'evolution_api_key' => $validated['evolution_api_key'],
            'whatsapp_enabled' => '1',
            'whatsapp_provider' => 'evolution',
        ]);

        return back()->with('success', 'تم حفظ بيانات الاتصال العامة (Base URL + API Key). لم يُحذف أي Instance.');
    }

    public function registerManual(Request $request): RedirectResponse
    {
        if (trim((string) $request->input('evolution_base_url', '')) === '') {
            $request->merge(['evolution_base_url' => null]);
        }

        $validated = $request->validate([
            'instance_name' => ['required', 'string', 'max:150'],
            'label' => ['nullable', 'string', 'max:150'],
            'evolution_base_url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\\/\\//i'],
            'evolution_api_key' => ['nullable', 'string', 'max:500'],
            'verify_connection' => ['nullable', 'boolean'],
            'set_as_default' => ['nullable', 'boolean'],
            'open_qr' => ['nullable', 'boolean'],
        ], [
            'evolution_base_url.regex' => 'رابط Evolution API يجب أن يبدأ بـ http:// أو https:// (وليس بريداً إلكترونياً).',
        ]);

        try {
            $baseUrl = trim((string) ($validated['evolution_base_url'] ?? ''));
            $apiKey = trim((string) ($validated['evolution_api_key'] ?? ''));

            // Persist shared credentials so QR/connect and auto-reply can use them.
            if ($baseUrl !== '' || $apiKey !== '') {
                $existing = $this->settingsService->getSettings();
                $this->settingsService->updateSettings([
                    'evolution_base_url' => $baseUrl !== '' ? rtrim($baseUrl, '/') : ($existing['evolution_base_url'] ?? ''),
                    'evolution_api_key' => $apiKey !== '' ? $apiKey : ($existing['evolution_api_key'] ?? ''),
                    'whatsapp_enabled' => '1',
                    'whatsapp_provider' => 'evolution',
                ]);
            }

            if (! $this->evolutionService->hasGlobalCredentials() && $baseUrl === '' && $apiKey === '') {
                return back()->with('error', 'احفظ رابط Evolution API ومفتاح API أولاً (في النموذج أو الإعدادات العامة).');
            }

            $instance = $this->evolutionService->registerManualInstance([
                'instance_name' => $validated['instance_name'],
                'label' => $validated['label'] ?? null,
                'evolution_base_url' => $baseUrl !== '' ? $baseUrl : null,
                'evolution_api_key' => $apiKey !== '' ? $apiKey : null,
                'ensure_remote' => true,
                'verify' => true,
                'set_as_default' => $request->boolean('set_as_default'),
            ]);

            $message = 'تمت إضافة Instance «'.$instance->instance_name.'». امسح QR لتفعيل واتساب.';

            return redirect()
                ->route('admin.evolution-api.instances.connect', ['instanceName' => $instance->instance_name])
                ->with('success', $message);
        } catch (Throwable $e) {
            return back()->with('error', EvolutionApiException::resolveUserMessage($e))->withInput();
        }
    }

    public function registerBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'instance_names' => ['required', 'string', 'max:5000'],
            'set_as_default_first' => ['nullable', 'boolean'],
        ]);

        $names = $this->evolutionService->parseInstanceNamesList($validated['instance_names']);
        if ($names === []) {
            return back()->with('error', 'أدخل اسم instance واحداً على الأقل (سطر لكل اسم).');
        }

        $added = 0;

        foreach ($names as $name) {
            try {
                $this->evolutionService->registerManualInstance([
                    'instance_name' => $name,
                    'verify' => false,
                    'set_as_default' => false,
                ]);
                $added++;
            } catch (Throwable) {
                continue;
            }
        }

        return back()->with('success', 'تمت إضافة '.$added.' instance يدوياً. يمكنك تحديث حالتها لاحقاً أو مسح QR لكل واحد.');
    }

    public function connect(string $instanceName): Response
    {
        $instance = EvolutionInstance::where('instance_name', $instanceName)->firstOrFail();
        $qr = $instance->qr_code;

        return Inertia::render('Evolution/Instances/Connect', [
            'instance' => [
                'instance_name' => $instance->instance_name,
                'connection_status' => $instance->connection_status,
                'connected' => $instance->isConnected(),
                'qr_src' => $qr ? (str_starts_with($qr, 'data:') ? $qr : 'data:image/png;base64,'.$qr) : null,
            ],
        ]);
    }

    public function fetchQr(string $instanceName): JsonResponse
    {
        try {
            try {
                $this->evolutionService->ensureRemoteInstance($instanceName);
            } catch (Throwable) {
                // connect may still work if instance already exists
            }

            $response = $this->evolutionService->clientFor(null, $instanceName)->connectInstance($instanceName);
            $qr = $response['base64'] ?? $response['qrcode']['base64'] ?? $response['code'] ?? null;

            if ($qr) {
                EvolutionInstance::where('instance_name', $instanceName)->update([
                    'qr_code' => $qr,
                    'connection_status' => 'connecting',
                ]);
            }

            return response()->json([
                'success' => true,
                'qr' => $qr,
                'raw' => $response,
                'message' => $qr ? null : 'لم يُرجَع رمز QR. تأكد أن الـ Instance موجود وغير متصل مسبقاً.',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => EvolutionApiException::resolveUserMessage($e),
            ], 422);
        }
    }

    public function status(string $instanceName): JsonResponse
    {
        try {
            $instance = EvolutionInstance::where('instance_name', $instanceName)->firstOrFail();
            $this->evolutionService->refreshInstanceFromApi($instance);
            $this->evolutionService->syncInstances(false);

            $fresh = $instance->fresh();

            return response()->json([
                'success' => true,
                'state' => $fresh->connection_status,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => EvolutionApiException::resolveUserMessage($e),
            ], 422);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'instanceName' => ['required', 'string', 'max:150'],
            'set_as_default' => ['nullable', 'boolean'],
        ]);

        $instanceName = trim($validated['instanceName']);

        try {
            $this->evolutionService->ensureRemoteInstance($instanceName);

            $this->evolutionService->registerManualInstance([
                'instance_name' => $instanceName,
                'verify' => true,
                'set_as_default' => $request->boolean('set_as_default'),
            ]);

            $this->evolutionService->syncInstances($request->boolean('set_as_default'));

            $message = 'تم إنشاء Instance «'.$instanceName.'». امسح QR للربط.';
            if ($request->boolean('set_as_default')) {
                $message .= ' وتم تعيينه كافتراضي.';
            }

            return redirect()
                ->route('admin.evolution-api.instances.connect', ['instanceName' => $instanceName])
                ->with('success', $message);
        } catch (Throwable $e) {
            $msg = strtolower($e->getMessage());
            if (str_contains($msg, 'already') || str_contains($msg, 'exist')) {
                $this->evolutionService->registerManualInstance([
                    'instance_name' => $instanceName,
                    'verify' => true,
                    'set_as_default' => $request->boolean('set_as_default'),
                ]);

                return redirect()
                    ->route('admin.evolution-api.instances.connect', ['instanceName' => $instanceName])
                    ->with('success', 'Instance «'.$instanceName.'» موجود مسبقاً. امسح QR إن لزم.');
            }

            return $this->evolutionErrorRedirect($e);
        }
    }

    public function link(Request $request): RedirectResponse
    {
        $request->merge([
            'instance_name' => trim((string) $request->input('instanceName', $request->input('instance_name', ''))),
            'verify_connection' => true,
        ]);

        return $this->registerManual($request);
    }

    public function setDefault(string $instanceName): RedirectResponse
    {
        $instance = EvolutionInstance::where('instance_name', $instanceName)->firstOrFail();

        try {
            $this->evolutionService->assignDefaultInstance($instance->instance_name);

            return back()->with('success', 'تم تعيين «'.$instance->instance_name.'» كـ Instance افتراضي.');
        } catch (Throwable $e) {
            return $this->evolutionErrorRedirect($e);
        }
    }

    public function restart(string $instanceName): RedirectResponse
    {
        try {
            $this->evolutionService->clientFor(null, $instanceName)->restartInstance($instanceName);

            return back()->with('success', 'تم إعادة تشغيل Instance.');
        } catch (Throwable $e) {
            return $this->evolutionErrorRedirect($e);
        }
    }

    public function logout(string $instanceName): RedirectResponse
    {
        try {
            $this->evolutionService->clientFor(null, $instanceName)->logoutInstance($instanceName);
            $this->evolutionService->syncInstances(false);

            return back()->with('success', 'تم تسجيل الخروج من Instance.');
        } catch (Throwable $e) {
            return $this->evolutionErrorRedirect($e);
        }
    }

    public function destroy(string $instanceName): RedirectResponse
    {
        $instance = EvolutionInstance::where('instance_name', $instanceName)->first();
        $remoteDeleted = false;
        $remoteAlreadyGone = false;

        if (! $instance?->is_manual) {
            try {
                $this->evolutionService->clientFor($instance, $instanceName)->deleteInstance($instanceName);
                $remoteDeleted = true;
            } catch (Throwable $e) {
                if (EvolutionApiException::isNotFound($e)) {
                    $remoteAlreadyGone = true;
                } elseif ($instance) {
                    return $this->evolutionErrorRedirect($e);
                }
            }
        }

        $wasDefault = (bool) ($instance?->is_default);
        $settingsName = $this->settingsService->getSettings()['evolution_instance_name'] ?? '';

        EvolutionInstance::where('instance_name', $instanceName)->delete();

        if ($wasDefault || $settingsName === $instanceName) {
            $replacement = EvolutionInstance::orderByDesc('is_default')
                ->orderByDesc('connection_status')
                ->orderBy('instance_name')
                ->first();

            if ($replacement) {
                $this->evolutionService->assignDefaultInstance($replacement->instance_name);
            } elseif ($settingsName === $instanceName) {
                $this->settingsService->updateSettings(['evolution_instance_name' => '']);
            }
        }

        $message = match (true) {
            $remoteDeleted => 'تم حذف Instance من Evolution والمنصة.',
            $remoteAlreadyGone => 'تم إزالة Instance من المنصة (لم يعد موجوداً على Evolution API).',
            default => 'تم حذف Instance من المنصة.',
        };

        return redirect()->route('admin.evolution-api.instances.index')->with('success', $message);
    }

    public function sync(): RedirectResponse
    {
        try {
            $refreshed = $this->evolutionService->syncAllRegisteredInstances();
            $discovered = $this->evolutionService->syncInstances(false);
            $poolCount = EvolutionInstance::rotationPoolCount();

            $message = 'تمت مزامنة '.count($refreshed).' instance مسجّل';
            if (count($discovered) > 0) {
                $message .= ' واكتشاف '.count($discovered).' من Evolution API';
            }
            $message .= '. جلسات التبديل النشطة: '.$poolCount.'.';

            if ($poolCount < 2) {
                $message .= ' لإتاحة التبديل بين رقمين، اربط instance إضافياً عبر QR حتى تصبح حالته open.';
            }

            return back()->with($poolCount >= 2 ? 'success' : 'warning', $message);
        } catch (Throwable $e) {
            return $this->evolutionErrorRedirect($e);
        }
    }

    public function toggleRotation(string $instanceName): RedirectResponse
    {
        $instance = EvolutionInstance::where('instance_name', $instanceName)->firstOrFail();
        $instance->update(['rotation_enabled' => ! $instance->rotation_enabled]);

        $status = $instance->rotation_enabled ? 'مفعّل' : 'معطّل';

        return back()->with('success', 'تم '.$status.' مشاركة «'.$instance->instance_name.'» في التبديل التلقائي.');
    }

    private function evolutionErrorRedirect(Throwable $e): RedirectResponse
    {
        return back()->with('error', EvolutionApiException::resolveUserMessage($e));
    }
}
