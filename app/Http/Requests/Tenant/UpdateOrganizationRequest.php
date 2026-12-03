<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('organization')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:200'],
            'declared_business_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'declared_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'declared_phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'declared_email' => ['sometimes', 'nullable', 'string', 'email', 'max:255'],
        ];
    }
}
