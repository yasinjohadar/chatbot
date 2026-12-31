<?php

namespace App\Services\WhatsApp\Evolution;

use App\Exceptions\WhatsAppApiException;
use App\Models\EvolutionInstance;
use App\Services\WhatsApp\AutoResponder\SentMessageRegistry;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Throwable;

class EvolutionRotatingSendService
{
    private const GLOBAL_SEND_CACHE_KEY = 'evolution_global_last_send';

    private const GLOBAL_SEND_LOCK_KEY = 'evolution_global_send_delay_lock';

    public function __construct(
        private WhatsAppSettingsService $settingsService,
        private EvolutionInstanceRotator $rotator,
        private EvolutionService $evolutionService,
    ) {}

    public function isRotationActive(): bool
    {
        $settings = $this->settingsService->getSettings();

        if (($settings['whatsapp_provider'] ?? '') !== 'evolution') {
            return false;
        }

        return filter_var($settings['evolution_rotation_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @template T
     *
     * @param  callable(string $instanceName): T  $sendFn
     * @return array{result: T, instance_name: string}
     */
    public function sendWithRotation(callable $sendFn, ?string $forcedInstanceName = null, bool $applyDelay = true): array
    {
        // Every API send is remembered so its `fromMe` webhook is not mistaken for staff typing on the phone.
        $registry = app(SentMessageRegistry::class);
        $sendFn = function (string $instanceName) use ($sendFn, $registry) {
            $result = $sendFn($instanceName);
            $registry->rememberFromResult($result);

            return $result;
        };

        if ($applyDelay) {
            $this->waitBeforeNextGlobalSend();
        }

        if ($forcedInstanceName !== null && $forcedInstanceName !== '') {
            if ($applyDelay) {
                $this->waitBeforeSend($forcedInstanceName);
            }

            $result = $sendFn($forcedInstanceName);

            return [
                'result' => $result,
                'instance_name' => $forcedInstanceName,
            ];
        }

        if (! $this->isRotationActive()) {
            $instanceName = $this->fallbackInstanceName();
            if ($instanceName === '') {
                throw new EvolutionApiException(
                    'لم يُحدَّد Instance افتراضي لـ Evolution API. راجع الإعدادات.',
                    'No default Evolution instance configured.',
                );
            }

            if ($applyDelay) {
                $this->waitBeforeSend($instanceName);
            }

            $result = $sendFn($instanceName);

            return [
                'result' => $result,
                'instance_name' => $instanceName,
            ];
        }

        $this->evolutionService->refreshRotationCandidates();
        $pool = $this->rotator->orderedPoolForFailover(true);

        if ($pool->isEmpty()) {
            throw new EvolutionApiException(
                'لا توجد أرقام متصلة ومفعّلة للتبديل. اربط رقماً إضافياً (open) وفعّل التبديل من صفحة Evolution Instances.',
                'Rotation pool is empty.',
            );
        }

        $lastException = null;

        foreach ($pool as $instance) {
            try {
                if ($applyDelay) {
                    $this->waitBeforeSend($instance->instance_name);
                }

                $result = $sendFn($instance->instance_name);
                $this->rotator->markUsed($instance);

                Log::channel('whatsapp')->info('Evolution rotation send succeeded', [
                    'instance' => $instance->instance_name,
                    'phone' => $instance->phone_number,
                ]);

                return [
                    'result' => $result,
                    'instance_name' => $instance->instance_name,
                ];
            } catch (Throwable $e) {
                $lastException = $e;
                Log::channel('whatsapp')->warning('Evolution rotation send failed, trying next instance', [
                    'instance' => $instance->instance_name,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($lastException instanceof EvolutionApiException) {
            throw $lastException;
        }

        if ($lastException instanceof WhatsAppApiException) {
            throw $lastException;
        }

        if ($lastException !== null) {
            throw $lastException;
        }

        throw new EvolutionApiException(
            'فشل الإرسال عبر جميع أرقام التبديل المتاحة ('.$pool->count().'). راجع حالة الاتصال في Evolution Instances.',
            'All rotation-eligible Evolution instances failed.',
        );
    }

    public function fallbackInstanceName(): string
    {
        $settings = $this->settingsService->getSettings();
        $configured = trim((string) ($settings['evolution_instance_name'] ?? ''));

        if ($configured !== '') {
            return $configured;
        }

        return EvolutionInstance::defaultInstance()?->instance_name ?? '';
    }

    /**
     * Enforce minimum gap between any Evolution send (all instances).
     */
    public function waitBeforeNextGlobalSend(): void
    {
        $this->waitForSlot(self::GLOBAL_SEND_CACHE_KEY, self::GLOBAL_SEND_LOCK_KEY);
    }

    /**
     * Enforce minimum gap between sends per instance (reduces ban risk).
     */
    public function waitBeforeSend(string $instanceName): void
    {
        $this->waitForSlot('evolution_instance_last_send:'.md5($instanceName), 'evolution_send_delay_lock:'.md5($instanceName));
    }

    /**
     * Reserve the next free send time, then wait for it OUTSIDE the lock: parallel senders queue up
     * one gap after another instead of timing out on the lock while someone else sleeps.
     */
    private function waitForSlot(string $cacheKey, string $lockKey): void
    {
        $delaySeconds = $this->settingsService->calculateDelay();
        if ($delaySeconds <= 0) {
            return;
        }

        $slot = Cache::lock($lockKey, 10)->block(10, function () use ($cacheKey, $delaySeconds): float {
            $last = Cache::get($cacheKey);
            $slot = is_numeric($last) ? max(microtime(true), (float) $last + $delaySeconds) : microtime(true);
            Cache::put($cacheKey, $slot, now()->addHours(2));

            return $slot;
        });

        $waitSeconds = $slot - microtime(true);
        if ($waitSeconds > 0) {
            Sleep::for((int) round($waitSeconds * 1_000_000))->microseconds();
        }
    }
}
