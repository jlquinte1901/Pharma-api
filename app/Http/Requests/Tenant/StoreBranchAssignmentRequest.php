<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBranchAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageAssignments', $this->route('branch')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');
        /** @var Branch $branch */
        $branch = $this->route('branch');

        return [
            'user_id' => [
                'required',
                'uuid',
                Rule::exists('users', 'id'),
                Rule::exists('pharmacy_memberships', 'user_id')
                    ->where('organization_id', $organization->getKey())
                    ->where('role', TenantRole::Staff->value),
                Rule::unique('branch_assignments', 'user_id')
                    ->where('branch_id', $branch->getKey()),
            ],
        ];
    }
}
