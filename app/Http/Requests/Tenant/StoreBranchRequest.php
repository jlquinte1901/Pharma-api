<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Branch::class, $this->route('organization')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:120'],
            'city_municipality' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:16'],
            'country' => ['sometimes', 'string', 'size:2', 'in:PH'],
            'phone' => ['nullable', 'string', 'max:32'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_source' => ['required', Rule::enum(LocationSource::class)],
            'hours' => ['sometimes', 'array', 'max:21'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('hours', []) as $index => $hour) {
                    if (! is_array($hour)) {
                        continue;
                    }

                    if (($hour['is_closed'] ?? false) === true) {
                        continue;
                    }

                    if (empty($hour['opens_at']) || empty($hour['closes_at'])) {
                        $validator->errors()->add(
                            "hours.{$index}.opens_at",
                            'Opening and closing times are required unless the branch is closed.',
                        );

                        continue;
                    }

                    if (strtotime((string) $hour['closes_at']) <= strtotime((string) $hour['opens_at'])) {
                        $validator->errors()->add(
                            "hours.{$index}.closes_at",
                            'Closing time must be after opening time.',
                        );
                    }
                }
            },
        ];
    }
}
