<?php

declare(strict_types=1);

namespace App\Domain\Platform\Support;

use App\Domain\Platform\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;

final class PlatformSettings
{
    private const string CACHE_KEY = 'platform-settings';

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, now()->addHour(), function (): array {
                $stored = PlatformSetting::query()
                    ->get()
                    ->mapWithKeys(fn (PlatformSetting $setting): array => [$setting->key => $setting->value])
                    ->all();

                return $this->mergeDefaults($stored);
            });
        } catch (\Throwable) {
            // Documentation generation, health checks, and early boot may run
            // before the database/cache schema exists. Fall back to config.
            return $this->mergeDefaults([]);
        }
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    private function mergeDefaults(array $stored): array
    {
        return [
            'freshness.fresh_hours' => (int) ($stored['freshness.fresh_hours'] ?? config('public.freshness.fresh_hours', 48)),
            'freshness.unknown_after_hours' => (int) ($stored['freshness.unknown_after_hours'] ?? config('public.freshness.unknown_after_hours', 168)),
            'radius.options' => array_values((array) ($stored['radius.options'] ?? config('public.radius_options_km', [2, 5, 10]))),
            'radius.max_km' => (int) ($stored['radius.max_km'] ?? config('public.max_radius_km', 50)),
            'disclaimer' => (string) ($stored['disclaimer'] ?? config('public.disclaimer')),
        ];
    }

    /**
     * @return array{fresh_hours: int, unknown_after_hours: int}
     */
    public function freshness(): array
    {
        $settings = $this->all();

        return [
            'fresh_hours' => (int) $settings['freshness.fresh_hours'],
            'unknown_after_hours' => (int) $settings['freshness.unknown_after_hours'],
        ];
    }

    public function set(string $key, mixed $value, ?string $description = null): void
    {
        PlatformSetting::putValue($key, $value, $description);
        Cache::forget(self::CACHE_KEY);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
