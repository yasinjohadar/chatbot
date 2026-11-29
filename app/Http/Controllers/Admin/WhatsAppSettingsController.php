<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoResponder\AssistantRunner;
use App\Services\WhatsApp\Evolution\EvolutionService;
use App\Services\WhatsApp\WhatsAppProviderFactory;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * General WhatsApp (Evolution-only) settings: enable/disable, delays,
 * and auto-reply flags. Connection details (base URL / API key / instance)
 * live under the dedicated Evolution API settings page.
 */
class WhatsAppSettingsController extends Controller
{
    public function __construct(
        private WhatsAppSettingsService $settingsService
    ) {}

    /**
     * Display settings page
     */
    public function index(): Response
    {
        $this->settingsService->initializeDefaults();
        $settings = $this->settingsService->getSettings();

        // Only the general / auto-reply fields: connection secrets stay on the server.
        return Inertia::render('WhatsApp/Settings', [
            'settings' => [
                ...collect($settings)->only([
                    'whatsapp_enabled', 'timeout',
                    'delay_between_messages', 'delay_between_broadcasts', 'max_messages_per_minute',
                    'random_delay_enabled', 'min_delay', 'max_delay',
                    'auto_reply', 'auto_reply_use_ai', 'auto_reply_message', 'auto_reply_ai_system_prompt',
                    'auto_reply_evolution_instance', 'auto_reply_initial_delay_min', 'auto_reply_initial_delay_max',
                    'auto_reply_typing_duration', 'auto_reply_debounce_seconds', 'auto_reply_max_chunks',
                    'auto_reply_chunk_max_chars', 'auto_reply_contact_cooldown', 'auto_reply_test_phone',
                    'auto_reply_private_enabled', 'auto_reply_groups_enabled', 'auto_reply_web_search_enabled',
                    'auto_reply_tech_system_prompt', 'auto_reply_search_provider', 'auto_reply_handoff_message',
                    'auto_reply_staff_pause_minutes', 'auto_reply_handoff_max_hours', 'auto_reply_history_messages',
                    'auto_reply_voice_enabled', 'auto_reply_images_enabled',
                ]),
                // Lists are edited one per line.
                'auto_reply_allowed_groups' => implode("\n", $settings['auto_reply_allowed_groups']),
                'auto_reply_customer_web_domains' => implode("\n", $settings['auto_reply_customer_web_domains']),
                'auto_reply_tech_web_domains' => implode("\n", $settings['auto_reply_tech_web_domains']),
                'auto_reply_search_api_key' => '',
            ],
            'hasSearchKey' => $settings['auto_reply_search_api_key'] !== '',
        ]);
    }

    /**
     * Run the assistant on a test question (nothing is sent to WhatsApp).
     */
    public function testReply(Request $request, AssistantRunner $assistant): JsonResponse
    {
        $data = $request->validate([
            'question' => 'required|string|max:2000',
            'mode' => 'required|in:customer,technical',
        ]);

        $settings = $this->settingsService->getAutoReplySettings();
        $reply = $assistant->reply($data['mode'], $data['question'], [], $settings);

        return response()->json($reply->toArray());
    }

    /**
     * Groups the support number belongs to (for the allow-list picker).
     */
    public function groups(EvolutionService $evolution, WhatsAppAutoReplyService $autoReply): JsonResponse
    {
        $instance = $autoReply->resolveSupportInstance($this->settingsService->getAutoReplySettings());
        if ($instance === '') {
            return response()->json(['message' => 'حدّد رقم الدعم (Instance) أولاً.'], 422);
        }

        try {
            $groups = $evolution->clientFor(null, $instance)->fetchAllGroups($instance);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'تعذّر جلب المجموعات: '.$e->getMessage()], 502);
        }

        return response()->json(collect($groups)->map(fn ($g) => [
            'jid' => (string) ($g['id'] ?? ''),
            'name' => (string) ($g['subject'] ?? $g['id'] ?? ''),
            'size' => (int) ($g['size'] ?? count($g['participants'] ?? [])),
        ])->filter(fn ($g) => $g['jid'] !== '')->values());
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'whatsapp_enabled' => 'nullable',
            'auto_reply' => 'nullable',
            'auto_reply_message' => 'nullable|string|max:1000',
            'auto_reply_use_ai' => 'nullable',
            'auto_reply_ai_system_prompt' => 'nullable|string|max:5000',
            'auto_reply_evolution_instance' => 'nullable|string|max:150',
            'auto_reply_initial_delay_min' => 'nullable|integer|min:0|max:60',
            'auto_reply_initial_delay_max' => 'nullable|integer|min:0|max:60',
            'auto_reply_typing_duration' => 'nullable|integer|min:0|max:30',
            'auto_reply_max_chunks' => 'nullable|integer|min:1|max:10',
            'auto_reply_chunk_max_chars' => 'nullable|integer|min:50|max:2000',
            'auto_reply_contact_cooldown' => 'nullable|integer|min:0|max:600',
            'auto_reply_debounce_seconds' => 'nullable|integer|min:1|max:120',
            'auto_reply_test_phone' => 'nullable|string|max:50',
            'timeout' => 'nullable|integer|min:1|max:300',
            'delay_between_messages' => 'nullable|integer|min:1|max:60',
            'delay_between_broadcasts' => 'nullable|integer|min:1|max:60',
            'max_messages_per_minute' => 'nullable|integer|min:1|max:100',
            'random_delay_enabled' => 'nullable',
            'min_delay' => 'nullable|integer|min:0|max:30',
            'max_delay' => 'nullable|integer|min:0|max:30',
            'auto_reply_private_enabled' => 'nullable',
            'auto_reply_groups_enabled' => 'nullable',
            'auto_reply_allowed_groups' => 'nullable|string|max:10000',
            'auto_reply_web_search_enabled' => 'nullable',
            'auto_reply_customer_web_domains' => 'nullable|string|max:5000',
            'auto_reply_tech_web_domains' => 'nullable|string|max:5000',
            'auto_reply_tech_system_prompt' => 'nullable|string|max:5000',
            'auto_reply_search_provider' => 'nullable|in:none,tavily,brave',
            'auto_reply_search_api_key' => 'nullable|string|max:500',
            'auto_reply_handoff_message' => 'nullable|string|max:1000',
            'auto_reply_staff_pause_minutes' => 'nullable|integer|min:1|max:10080',
            'auto_reply_handoff_max_hours' => 'nullable|integer|min:1|max:720',
            'auto_reply_history_messages' => 'nullable|integer|min:0|max:40',
            'auto_reply_voice_enabled' => 'nullable',
            'auto_reply_images_enabled' => 'nullable',
        ], [
            'timeout.integer' => 'المهلة الزمنية يجب أن تكون رقماً',
            'timeout.min' => 'المهلة الزمنية يجب أن تكون على الأقل ثانية واحدة',
            'timeout.max' => 'المهلة الزمنية يجب أن تكون أقل من 300 ثانية',
        ]);

        try {
            $validated['whatsapp_provider'] = 'evolution';
            $validated['whatsapp_enabled'] = $request->boolean('whatsapp_enabled') ? '1' : '0';
            $validated['auto_reply'] = $request->boolean('auto_reply') ? '1' : '0';
            $validated['auto_reply_use_ai'] = $request->boolean('auto_reply_use_ai') ? '1' : '0';
            $validated['random_delay_enabled'] = $request->boolean('random_delay_enabled') ? '1' : '0';
            foreach (['auto_reply_private_enabled', 'auto_reply_groups_enabled', 'auto_reply_web_search_enabled', 'auto_reply_voice_enabled', 'auto_reply_images_enabled'] as $flag) {
                $validated[$flag] = $request->boolean($flag) ? '1' : '0';
            }
            // Empty key field = keep the saved key.
            if (blank($validated['auto_reply_search_api_key'] ?? null)) {
                unset($validated['auto_reply_search_api_key']);
            }

            $this->settingsService->updateSettings($validated);

            return redirect()->route('admin.whatsapp-settings.index')
                           ->with('success', 'تم حفظ الإعدادات بنجاح.');
        } catch (\Exception $e) {
            Log::error('Error updating WhatsApp settings: '.$e->getMessage());

            return redirect()->back()
                           ->with('error', 'حدث خطأ أثناء حفظ الإعدادات: '.$e->getMessage())
                           ->withInput();
        }
    }

    /**
     * Test connection to the Evolution API using saved (or overridden) settings.
     */
    public function testConnection(Request $request)
    {
        try {
            $settings = $this->settingsService->getSettings();

            $config = [
                'base_url' => $request->input('evolution_base_url', $settings['evolution_base_url'] ?? ''),
                'api_key' => $request->input('evolution_api_key') ?: ($settings['evolution_api_key'] ?? ''),
                'instance_name' => $request->input('evolution_instance_name', $settings['evolution_instance_name'] ?? ''),
            ];

            $providerInstance = WhatsAppProviderFactory::create('evolution', $config);
            $result = $providerInstance->testConnection();

            return response()->json($result, $result['success'] ? 200 : 500);
        } catch (\Exception $e) {
            Log::error('Error testing WhatsApp connection: '.$e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: '.$e->getMessage(),
            ], 500);
        }
    }
}
