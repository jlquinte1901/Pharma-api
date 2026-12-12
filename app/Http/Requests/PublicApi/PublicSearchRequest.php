<?php

declare(strict_types=1);

namespace App\Http\Requests\PublicApi;

use App\Domain\Platform\Support\PlatformSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class PublicSearchRequest extends FormRequest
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
        $maxRadius = (int) app(PlatformSettings::class)->all()['radius.max_km'];

        return [
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'medicine_id' => ['sometimes', 'nullable', 'uuid'],
            'strength' => ['sometimes', 'nullable', 'string', 'max:50'],
            'dosage_form' => ['sometimes', 'nullable', 'string', 'max:50'],
            'lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'area' => ['sometimes', 'nullable', 'string', 'max:200'],
            'radius_km' => ['sometimes', 'numeric', 'min:0.5', 'max:'.$maxRadius],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.config('public.per_page_max', 50)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasLat = $this->filled('lat');
                $hasLng = $this->filled('lng');
                $hasArea = $this->filled('area');

                if ($hasLat !== $hasLng) {
                    $validator->errors()->add('lat', 'Latitude and longitude must be provided together.');
                }

                if (! $hasArea && ! ($hasLat && $hasLng)) {
                    $validator->errors()->add('area', 'Provide latitude and longitude, or an area.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'q' => trim((string) $this->input('q')),
            'area' => $this->filled('area') ? trim((string) $this->input('area')) : null,
            'strength' => $this->filled('strength') ? trim((string) $this->input('strength')) : null,
            'dosage_form' => $this->filled('dosage_form') ? trim((string) $this->input('dosage_form')) : null,
        ]);
    }
}
