<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePlatformSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'freshness' => ['sometimes', 'array'],
            'freshness.fresh_hours' => ['sometimes', 'integer', 'min:1', 'max:8760'],
            'freshness.unknown_after_hours' => ['sometimes', 'integer', 'min:1', 'max:8760'],
            'radius' => ['sometimes', 'array'],
            'radius.options' => ['sometimes', 'array', 'min:1', 'max:10'],
            'radius.options.*' => ['numeric', 'min:0.5', 'max:100'],
            'radius.max_km' => ['sometimes', 'numeric', 'min:1', 'max:500'],
            'disclaimer' => ['sometimes', 'string', 'max:1000'],
        ];
    }
}
