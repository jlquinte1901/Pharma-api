<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Tenancy\Enums\OrganizationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOrganizationStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([OrganizationStatus::Active->value, OrganizationStatus::Suspended->value]),
            ],
        ];
    }
}
