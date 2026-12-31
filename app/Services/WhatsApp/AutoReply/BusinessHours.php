<?php

namespace App\Services\WhatsApp\AutoReply;

use Illuminate\Support\Carbon;

/**
 * The team's working hours (per weekday, in the configured timezone).
 * Days use Carbon's dayOfWeek: 0 = Sunday … 6 = Saturday.
 */
class BusinessHours
{
    public const DAY_NAMES = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    /** Sunday–Thursday 09:00–17:00. */
    public const DEFAULT_SCHEDULE = [
        ['open' => true, 'from' => '09:00', 'to' => '17:00'],
        ['open' => true, 'from' => '09:00', 'to' => '17:00'],
        ['open' => true, 'from' => '09:00', 'to' => '17:00'],
        ['open' => true, 'from' => '09:00', 'to' => '17:00'],
        ['open' => true, 'from' => '09:00', 'to' => '17:00'],
        ['open' => false, 'from' => '09:00', 'to' => '17:00'],
        ['open' => false, 'from' => '09:00', 'to' => '17:00'],
    ];

    /**
     * @param  array<int, array{open: bool, from: string, to: string}>  $schedule  7 days
     */
    public function __construct(private array $schedule, private string $timezone) {}

    public static function fromSettings(array $settings): self
    {
        return new self(
            self::normalize($settings['auto_reply_hours'] ?? null),
            (string) ($settings['auto_reply_hours_timezone'] ?? 'Asia/Damascus'),
        );
    }

    /** Accepts the stored JSON (or array) and always returns 7 valid days. */
    public static function normalize(mixed $schedule): array
    {
        if (is_string($schedule)) {
            $schedule = json_decode($schedule, true);
        }
        $schedule = is_array($schedule) ? array_values($schedule) : [];
        $time = fn ($v, $fallback) => is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : $fallback;

        $days = [];
        foreach (self::DEFAULT_SCHEDULE as $i => $default) {
            $day = is_array($schedule[$i] ?? null) ? $schedule[$i] : $default;
            $days[] = [
                'open' => filter_var($day['open'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'from' => $time($day['from'] ?? null, $default['from']),
                'to' => $time($day['to'] ?? null, $default['to']),
            ];
        }

        return $days;
    }

    public function isOpen(?Carbon $at = null): bool
    {
        $local = ($at ?? now())->copy()->timezone($this->timezone);
        $day = $this->schedule[$local->dayOfWeek];
        $time = $local->format('H:i');

        return $day['open'] && $time >= $day['from'] && $time < $day['to'];
    }

    /** Next time the team is available (in the configured timezone), or null if never open. */
    public function nextOpening(?Carbon $at = null): ?Carbon
    {
        $local = ($at ?? now())->copy()->timezone($this->timezone);

        for ($offset = 0; $offset <= 7; $offset++) {
            $date = $local->copy()->addDays($offset);
            $day = $this->schedule[$date->dayOfWeek];
            if (! $day['open']) {
                continue;
            }
            $opening = $date->copy()->setTimeFromTimeString($day['from']);
            if ($opening->greaterThan($local)) {
                return $opening;
            }
        }

        return null;
    }

    /** e.g. "الأحد الساعة 09:00" (or "اليوم/غداً الساعة …"). */
    public function describeNextOpening(?Carbon $at = null): ?string
    {
        $next = $this->nextOpening($at);
        if ($next === null) {
            return null;
        }
        $today = ($at ?? now())->copy()->timezone($this->timezone)->startOfDay();
        $days = (int) $today->diffInDays($next->copy()->startOfDay());
        $when = match ($days) {
            0 => 'اليوم',
            1 => 'غداً',
            default => 'يوم '.self::DAY_NAMES[$next->dayOfWeek],
        };

        return $when.' الساعة '.$next->format('H:i');
    }
}
