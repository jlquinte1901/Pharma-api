<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Tenancy\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewReports', $this->route('organization')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');

        return [
            'branch_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('pharmacy_branches', 'id')->where('organization_id', $organization->getKey()),
            ],
            'inventory_item_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('inventory_items', 'id')->where('organization_id', $organization->getKey()),
            ],
            'actor_id' => ['sometimes', 'nullable', 'uuid'],
            'action' => ['sometimes', 'nullable', 'string', 'max:100'],
            'from' => ['sometimes', 'nullable', 'date'],
            'to' => ['sometimes', 'nullable', 'date', 'after_or_equal:from'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
