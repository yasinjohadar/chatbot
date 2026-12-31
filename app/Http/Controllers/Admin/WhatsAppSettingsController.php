<?php

namespace App\Http\Controllers\Admin;

use App\Ai\Support\AiConfiguration;
use App\Http\Controllers\Controller;
use App\Services\Ai\AiPanelConfigService;
use App\Services\WhatsApp\AutoReply\BusinessHours;
use App\Services\WhatsApp\AutoReply\ReplyPart;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoReply\WhatsAppReplyComposer;
use App\Services\WhatsApp\AutoResponder\AssistantRunner;
use App\Services\WhatsApp\AutoResponder\ReplyModelResolver;
use App\Services\WhatsApp\Evolution\EvolutionService;
use App\Services\WhatsApp\WhatsAppProviderFactory;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Ai\Enums\Lab;

/**
 * General WhatsApp (Evolution-only) settings: enable/disable, delays,
 * and auto-reply flags. Connection details (base URL / API key / instance)
 * live under the dedicated Evolution API settings page.
 */
class WhatsAppSettingsController extends Controller
{
    public function __construct(
        private WhatsAppSettingsService $settingsService,
        private AiPanelConfigService $aiPanel,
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
                    'auto_reply', 'auto_reply_use_ai', 'auto_reply_ai_model_id', 'auto_reply_message', 'auto_reply_ai_system_prompt',
                    'auto_reply_evolution_instance', 'auto_reply_initial_delay_min', 'auto_reply_initial_delay_max',
                    'auto_reply_typing_duration', 'auto_reply_debounce_seconds', 'auto_reply_max_chunks',
                    'auto_reply_chunk_max_chars', 'auto_reply_contact_cooldown', 'auto_reply_test_phone',
                    'auto_reply_private_enabled', 'auto_reply_groups_enabled', 'auto_reply_web_search_enabled',
                    'auto_reply_tech_system_prompt', 'auto_reply_search_provider', 'auto_reply_handoff_message',
                    'auto_reply_staff_pause_minutes', 'auto_reply_handoff_max_hours', 'auto_reply_history_messages',
                    'auto_reply_general_knowledge_enabled', 'auto_reply_voice_enabled', 'auto_reply_images_enabled', 'auto_reply_files_enabled',
                    'auto_reply_code_file_min_lines', 'auto_reply_tech_effort', 'auto_reply_approved_min_score',
                    'auto_reply_welcome_enabled', 'auto_reply_welcome_message', 'auto_reply_welcome_after_days',
                    'auto_reply_menu_enabled', 'auto_reply_hours_enabled', 'auto_reply_hours', 'auto_reply_hours_timezone',
                    'auto_reply_hours_mode', 'auto_reply_offhours_message',
                    'auto_reply_followup_enabled', 'auto_reply_followup_days', 'auto_reply_followup_message',
                ]),
                'auto_reply_ai_model_id' => (string) ($settings['auto_reply_ai_model_id'] ?? ''),
                'auto_reply_menu_items' => implode("\n", $settings['auto_reply_menu_items']),
                // Lists are edited one per line.
                'auto_reply_allowed_groups' => implode("\n", $settings['auto_reply_allowed_groups']),
                'auto_reply_customer_web_domains' => implode("\n", $settings['auto_reply_customer_web_domains']),
                'auto_reply_tech_web_domains' => implode("\n", $settings['auto_reply_tech_web_domains']),
                'auto_reply_search_api_key' => '',
            ],
            'hasSearchKey' => $settings['auto_reply_search_api_key'] !== '',
            ...$this->replyModelProps((string) ($settings['auto_reply_ai_model_id'] ?? '')),
        ]);
    }

    /**
     * The models the admin can pick for replies (active chat/text models of any provider),
     * the general default they fall back to, and whether the saved choice is still usable.
     */
    private function replyModelProps(string $selectedId): array
    {
        $config = $this->aiPanel->mergedConfig();
        $providers = (array) ($config['providers'] ?? []);
        $labels = (array) ($config['provider_labels'] ?? []);

        $models = array_map(fn (array $entry) => [
            'id' => (string) $entry['id'],
            'name' => (string) ($entry['name'] ?? $entry['model_key']),
            'provider' => (string) $entry['provider'],
            'provider_label' => (string) ($labels[$entry['provider']] ?? $entry['provider']),
            'model_key' => (string) $entry['model_key'],
            'has_key' => ReplyModelResolver::providerHasKey($providers, (string) $entry['provider']),
        ], ReplyModelResolver::candidates((array) ($config['registry'] ?? [])));

        $defaultProvider = AiConfiguration::textProvider();
        $defaultProvider = $defaultProvider instanceof Lab ? $defaultProvider->value : (string) $defaultProvider;

        return [
            'replyModels' => $models,
            'defaultReplyModel' => [
                'provider_label' => (string) ($labels[$defaultProvider] ?? $defaultProvider),
                'model_key' => AiConfiguration::textModel('chat'),
            ],
            'selectedReplyModelMissing' => $selectedId !== '' && ! collect($models)->contains('id', $selectedId),
        ];
    }

    /**
     * Run the assistant on a test question (nothing is sent to WhatsApp).
     */
    public function testReply(Request $request, AssistantRunner $assistant, WhatsAppReplyComposer $composer): JsonResponse
    {
        $data = $request->validate([
            'question' => 'required|string|max:2000',
            'mode' => 'required|in:customer,technical',
        ]);

        $settings = $this->settingsService->getAutoReplySettings();
        $reply = $assistant->reply($data['mode'], $data['question'], [], $settings);

        // Show the answer exactly as it would be sent: messages and files.
        $parts = $reply->text === null ? [] : $composer->compose(
            $reply->text,
            (int) $settings['auto_reply_chunk_max_chars'],
            (int) $settings['auto_reply_max_chunks'],
            (int) $settings['auto_reply_code_file_min_lines'],
        );

        return response()->json([...$reply->toArray(), 'parts' => array_map(fn (ReplyPart $p) => $p->toArray(), $parts)]);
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
            'auto_reply_ai_model_id' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (ReplyModelResolver::find($this->aiPanel->registry(), (string) $value) === null) {
                    $fail('النموذج المختار غير موجود أو غير مفعّل في صفحة النماذج.');
                }
            }],
            'auto_reply_ai_system_prompt' => 'nullable|string|max:5000',
            'auto_reply_evolution_instance' => 'nullable|string|max:150',
            'auto_reply_initial_delay_min' => 'nullable|integer|min:0|max:60',
            'auto_reply_initial_delay_max' => 'nullable|integer|min:0|max:60',
            'auto_reply_typing_duration' => 'nullable|integer|min:0|max:30',
            'auto_reply_max_chunks' => 'nullable|integer|min:1|max:10',
            'auto_reply_chunk_max_chars' => 'nullable|integer|min:50|max:2000',
            'auto_reply_contact_cooldown' => 'nullable|integer|min:0|max:600',
            'auto_reply_debounce_seconds' => 'nullable|integer|min:1|max:120',
            'auto_reply_test_phone' => ['nullable', 'string', 'max:100', 'regex:/^[\d\s+\-,;()]*$/'],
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
            'auto_reply_general_knowledge_enabled' => 'nullable',
            'auto_reply_files_enabled' => 'nullable',
            'auto_reply_code_file_min_lines' => 'nullable|integer|min:5|max:200',
            'auto_reply_approved_min_score' => 'nullable|numeric|min:0.5|max:0.99',
            'auto_reply_welcome_enabled' => 'nullable',
            'auto_reply_welcome_message' => 'nullable|string|max:1000',
            'auto_reply_welcome_after_days' => 'nullable|integer|min:1|max:365',
            'auto_reply_menu_enabled' => 'nullable',
            'auto_reply_menu_items' => 'nullable|string|max:2000',
            'auto_reply_hours_enabled' => 'nullable',
            'auto_reply_hours' => 'nullable|array|size:7',
            'auto_reply_hours.*.open' => 'boolean',
            'auto_reply_hours.*.from' => 'required_with:auto_reply_hours|date_format:H:i',
            'auto_reply_hours.*.to' => 'required_with:auto_reply_hours|date_format:H:i',
            'auto_reply_hours_timezone' => 'nullable|timezone',
            'auto_reply_hours_mode' => 'nullable|in:'.implode(',', WhatsAppSettingsService::HOURS_MODES),
            'auto_reply_offhours_message' => 'nullable|string|max:1000',
            'auto_reply_followup_enabled' => 'nullable',
            'auto_reply_followup_days' => 'nullable|integer|min:1|max:30',
            'auto_reply_followup_message' => 'nullable|string|max:1000',
            'auto_reply_tech_effort' => 'nullable|in:'.implode(',', WhatsAppSettingsService::TECH_EFFORTS),
        ], [
            'timeout.integer' => 'المهلة الزمنية يجب أن تكون رقماً',
            'timeout.min' => 'المهلة الزمنية يجب أن تكون على الأقل ثانية واحدة',
            'timeout.max' => 'المهلة الزمنية يجب أن تكون أقل من 300 ثانية',
        ]);

        // Each day must close after it opens.
        if (isset($validated['auto_reply_hours'])) {
            foreach ($validated['auto_reply_hours'] as $i => $day) {
                if (filter_var($day['open'] ?? false, FILTER_VALIDATE_BOOLEAN) && $day['to'] <= $day['from']) {
                    throw \Illuminate\Validation\ValidationException::withMessages(["auto_reply_hours.$i.to" => 'وقت الإغلاق يجب أن يكون بعد وقت الفتح.']);
                }
            }
            $validated['auto_reply_hours'] = json_encode(BusinessHours::normalize($validated['auto_reply_hours']));
        }
        try {
            $validated['whatsapp_provider'] = 'evolution';
            $validated['whatsapp_enabled'] = $request->boolean('whatsapp_enabled') ? '1' : '0';
            $validated['auto_reply'] = $request->boolean('auto_reply') ? '1' : '0';
            $validated['auto_reply_use_ai'] = $request->boolean('auto_reply_use_ai') ? '1' : '0';
            $validated['random_delay_enabled'] = $request->boolean('random_delay_enabled') ? '1' : '0';
            foreach (['auto_reply_private_enabled', 'auto_reply_general_knowledge_enabled', 'auto_reply_groups_enabled', 'auto_reply_web_search_enabled', 'auto_reply_voice_enabled', 'auto_reply_images_enabled', 'auto_reply_files_enabled',
                'auto_reply_welcome_enabled', 'auto_reply_menu_enabled', 'auto_reply_hours_enabled', 'auto_reply_followup_enabled'] as $flag) {
                $validated[$flag] = $request->boolean($flag) ? '1' : '0';
            }
            // Empty choice = the general default chat model.
            if (array_key_exists('auto_reply_ai_model_id', $validated)) {
                $validated['auto_reply_ai_model_id'] = (string) ($validated['auto_reply_ai_model_id'] ?? '');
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
