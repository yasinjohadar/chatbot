<?php

namespace App\Services\WhatsApp;

use App\Models\SystemSetting;
use Exception;
use Illuminate\Support\Facades\Crypt;

class WhatsAppSettingsService
{
    /**
     * Get WhatsApp settings from database (Evolution-only).
     */
    public function getSettings(): array
    {
        $settings = SystemSetting::where('group', 'whatsapp')
            ->get()
            ->keyBy('key')
            ->map(fn ($setting) => $setting->value)
            ->toArray();

        return [
            'whatsapp_enabled' => filter_var($settings['whatsapp_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'whatsapp_provider' => 'evolution',
            'auto_reply' => filter_var($settings['auto_reply'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'auto_reply_message' => $settings['auto_reply_message'] ?? 'شكراً لك، تم استلام رسالتك. سنرد عليك قريباً.',
            'auto_reply_use_ai' => filter_var($settings['auto_reply_use_ai'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'auto_reply_ai_model_id' => $settings['auto_reply_ai_model_id'] ?? null,
            'auto_reply_ai_system_prompt' => $settings['auto_reply_ai_system_prompt'] ?? '',
            'auto_reply_evolution_instance' => $settings['auto_reply_evolution_instance'] ?? '',
            'auto_reply_faq_context' => $settings['auto_reply_faq_context'] ?? '',
            'auto_reply_initial_delay_min' => (int) ($settings['auto_reply_initial_delay_min'] ?? 2),
            'auto_reply_initial_delay_max' => (int) ($settings['auto_reply_initial_delay_max'] ?? 5),
            'auto_reply_typing_duration' => (int) ($settings['auto_reply_typing_duration'] ?? 3),
            'auto_reply_max_chunks' => (int) ($settings['auto_reply_max_chunks'] ?? 3),
            'auto_reply_chunk_max_chars' => (int) ($settings['auto_reply_chunk_max_chars'] ?? 350),
            'auto_reply_contact_cooldown' => (int) ($settings['auto_reply_contact_cooldown'] ?? 45),
            'auto_reply_debounce_seconds' => (int) ($settings['auto_reply_debounce_seconds'] ?? 8),
            'auto_reply_test_phone' => $settings['auto_reply_test_phone'] ?? '',
            'timeout' => (int) ($settings['timeout'] ?? 30),
            'delay_between_messages' => (int) ($settings['delay_between_messages'] ?? 3),
            'delay_between_broadcasts' => (int) ($settings['delay_between_broadcasts'] ?? 5),
            'max_messages_per_minute' => (int) ($settings['max_messages_per_minute'] ?? 20),
            'random_delay_enabled' => filter_var($settings['random_delay_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'min_delay' => (int) ($settings['min_delay'] ?? 2),
            'max_delay' => (int) ($settings['max_delay'] ?? 5),
            'evolution_base_url' => $this->normalizeServiceUrl($settings['evolution_base_url'] ?? ''),
            'evolution_api_key' => $this->decryptIfEncrypted($settings['evolution_api_key'] ?? ''),
            'evolution_instance_name' => $settings['evolution_instance_name'] ?? '',
            'evolution_rotation_enabled' => filter_var($settings['evolution_rotation_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'evolution_webhook_secret' => $this->decryptIfEncrypted($settings['evolution_webhook_secret'] ?? ''),
            'evolution_webhook_base_url' => rtrim(trim($settings['evolution_webhook_base_url'] ?? ''), '/'),
        ];
    }

    public function updateSettings(array $newSettings): void
    {
        foreach ($newSettings as $key => $value) {
            if (in_array($key, ['evolution_api_key', 'evolution_webhook_secret'], true) && ! empty($value)) {
                $value = Crypt::encryptString($value);
            }

            if ($key === 'evolution_base_url' && is_string($value)) {
                $value = $this->normalizeServiceUrl($value);
            }

            if ($key === 'evolution_webhook_base_url' && is_string($value)) {
                $value = rtrim(trim($value), '/');
            }

            // Force provider to evolution
            if ($key === 'whatsapp_provider') {
                $value = 'evolution';
            }

            SystemSetting::set($key, $value, 'string', 'whatsapp');
        }
    }

    public function initializeDefaults(): void
    {
        $defaults = [
            'whatsapp_enabled' => false,
            'whatsapp_provider' => 'evolution',
            'auto_reply' => false,
            'auto_reply_message' => 'شكراً لك، تم استلام رسالتك. سنرد عليك قريباً.',
            'auto_reply_use_ai' => false,
            'auto_reply_ai_model_id' => '',
            'auto_reply_ai_system_prompt' => '',
            'auto_reply_evolution_instance' => '',
            'auto_reply_faq_context' => '',
            'auto_reply_initial_delay_min' => '2',
            'auto_reply_initial_delay_max' => '5',
            'auto_reply_typing_duration' => '3',
            'auto_reply_max_chunks' => '3',
            'auto_reply_chunk_max_chars' => '350',
            'auto_reply_contact_cooldown' => '45',
            'auto_reply_debounce_seconds' => '8',
            'auto_reply_test_phone' => '',
            'timeout' => 30,
            'delay_between_messages' => '3',
            'delay_between_broadcasts' => '5',
            'max_messages_per_minute' => '20',
            'random_delay_enabled' => 'true',
            'min_delay' => '2',
            'max_delay' => '5',
            'evolution_base_url' => '',
            'evolution_api_key' => '',
            'evolution_instance_name' => '',
            'evolution_rotation_enabled' => 'true',
            'evolution_webhook_secret' => '',
            'evolution_webhook_base_url' => '',
        ];

        foreach ($defaults as $key => $value) {
            if (! SystemSetting::byKey($key)->ofGroup('whatsapp')->exists()) {
                SystemSetting::set($key, $value, 'string', 'whatsapp');
            }
        }
    }

    public function getProviderConfig(): array
    {
        $settings = $this->getSettings();

        return [
            'base_url' => $settings['evolution_base_url'],
            'api_key' => $settings['evolution_api_key'],
            'instance_name' => $settings['evolution_instance_name'],
            'timeout' => $settings['timeout'] ?? 30,
        ];
    }

    public function getAutoReplySettings(): array
    {
        $settings = $this->getSettings();

        return [
            'auto_reply' => $settings['auto_reply'],
            'auto_reply_use_ai' => $settings['auto_reply_use_ai'],
            'auto_reply_message' => $settings['auto_reply_message'],
            'auto_reply_ai_model_id' => $settings['auto_reply_ai_model_id'],
            'auto_reply_ai_system_prompt' => $settings['auto_reply_ai_system_prompt'],
            'auto_reply_evolution_instance' => $settings['auto_reply_evolution_instance'],
            'auto_reply_faq_context' => $settings['auto_reply_faq_context'],
            'auto_reply_initial_delay_min' => $settings['auto_reply_initial_delay_min'],
            'auto_reply_initial_delay_max' => $settings['auto_reply_initial_delay_max'],
            'auto_reply_typing_duration' => $settings['auto_reply_typing_duration'],
            'auto_reply_max_chunks' => $settings['auto_reply_max_chunks'],
            'auto_reply_chunk_max_chars' => $settings['auto_reply_chunk_max_chars'],
            'auto_reply_contact_cooldown' => $settings['auto_reply_contact_cooldown'],
            'auto_reply_debounce_seconds' => $settings['auto_reply_debounce_seconds'],
            'auto_reply_test_phone' => $settings['auto_reply_test_phone'],
            'whatsapp_provider' => 'evolution',
            'whatsapp_enabled' => $settings['whatsapp_enabled'],
        ];
    }

    public function getDelaySettings(): array
    {
        $settings = $this->getSettings();

        return [
            'delay_between_messages' => $settings['delay_between_messages'],
            'delay_between_broadcasts' => $settings['delay_between_broadcasts'],
            'max_messages_per_minute' => $settings['max_messages_per_minute'],
            'random_delay_enabled' => $settings['random_delay_enabled'],
            'min_delay' => $settings['min_delay'],
            'max_delay' => $settings['max_delay'],
        ];
    }

    public function calculateDelay(?int $customDelay = null): int
    {
        $delaySettings = $this->getDelaySettings();
        $baseDelay = $customDelay ?? $delaySettings['delay_between_messages'];

        if ($delaySettings['random_delay_enabled']) {
            return $baseDelay + rand($delaySettings['min_delay'], $delaySettings['max_delay']);
        }

        return $baseDelay;
    }

    protected function normalizeServiceUrl(string $url): string
    {
        $url = trim($url);
        if (str_starts_with($url, '/')) {
            $url = substr($url, 1);
        }

        return rtrim($url, '/');
    }

    protected function decryptIfEncrypted(?string $value): string
    {
        if (empty($value)) {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (Exception $e) {
            return $value;
        }
    }
}
