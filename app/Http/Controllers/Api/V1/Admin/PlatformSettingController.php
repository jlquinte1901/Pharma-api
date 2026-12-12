<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Support\PlatformSettings;
use App\Http\Requests\Admin\UpdatePlatformSettingsRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class PlatformSettingController
{
    public function index(PlatformSettings $settings): JsonResponse
    {
        return response()->json(['data' => $this->payload($settings)]);
    }

    public function update(
        UpdatePlatformSettingsRequest $request,
        PlatformSettings $settings,
    ): JsonResponse {
        $validated = $request->validated();
        $before = $settings->all();

        if (isset($validated['freshness'])) {
            foreach ($validated['freshness'] as $key => $value) {
                $settings->set("freshness.{$key}", $value);
            }
        }

        if (isset($validated['radius'])) {
            if (isset($validated['radius']['options'])) {
                $settings->set('radius.options', array_values($validated['radius']['options']));
            }

            if (isset($validated['radius']['max_km'])) {
                $settings->set('radius.max_km', (float) $validated['radius']['max_km']);
            }
        }

        if (isset($validated['disclaimer'])) {
            $settings->set('disclaimer', (string) $validated['disclaimer']);
        }

        /** @var User $actor */
        $actor = $request->user();

        AuditLog::record(
            $actor,
            AuditAction::PLATFORM_SETTINGS_UPDATED,
            null,
            $before,
            $settings->all(),
        );

        return response()->json(['data' => $this->payload($settings)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(PlatformSettings $settings): array
    {
        $values = $settings->all();

        return [
            'freshness' => [
                'fresh_hours' => (int) $values['freshness.fresh_hours'],
                'unknown_after_hours' => (int) $values['freshness.unknown_after_hours'],
            ],
            'radius' => [
                'options' => $values['radius.options'],
                'max_km' => (int) $values['radius.max_km'],
            ],
            'disclaimer' => (string) $values['disclaimer'],
        ];
    }
}
