<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMemberRequest extends FormRequest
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
            'role' => ['sometimes', Rule::enum(TenantRole::class)],
            'branch_ids' => ['sometimes', 'array'],
            'branch_ids.*' => [
                'uuid',
                'distinct',
                Rule::exists('pharmacy_branches', 'id')
                    ->where('organization_id', $organization->getKey()),
            ],
        ];
    }
}
