<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageStaff', $this->route('organization')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');

        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::enum(TenantRole::class)],
            'branch_ids' => ['sometimes', 'array', 'required_if:role,staff', 'min:1'],
            'branch_ids.*' => [
                'uuid',
                'distinct',
                Rule::exists('pharmacy_branches', 'id')
                    ->where('organization_id', $organization->getKey()),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }
}
