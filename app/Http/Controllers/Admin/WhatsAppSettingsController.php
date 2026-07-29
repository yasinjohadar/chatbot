<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WhatsAppProviderFactory;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
    public function index()
    {
        $this->settingsService->initializeDefaults();
        $settings = $this->settingsService->getSettings();

        return view('admin.pages.whatsapp-settings.index', compact('settings'));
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
        ], [
            'timeout.integer' => 'المهلة الزمنية يجب أن تكون رقماً',
            'timeout.min' => 'المهلة الزمنية يجب أن تكون على الأقل ثانية واحدة',
            'timeout.max' => 'المهلة الزمنية يجب أن تكون أقل من 300 ثانية',
        ]);

        try {
            $validated['whatsapp_provider'] = 'evolution';
            $validated['whatsapp_enabled'] = $request->has('whatsapp_enabled') ? '1' : '0';
            $validated['auto_reply'] = $request->has('auto_reply') ? '1' : '0';
            $validated['auto_reply_use_ai'] = $request->has('auto_reply_use_ai') ? '1' : '0';
            $validated['random_delay_enabled'] = $request->has('random_delay_enabled') ? '1' : '0';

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
