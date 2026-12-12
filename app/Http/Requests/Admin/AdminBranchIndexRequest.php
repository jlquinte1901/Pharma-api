<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AdminBranchIndexRequest extends FormRequest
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
            'organization_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('pharmacy_organizations', 'id')],
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'nullable', Rule::enum(BranchStatus::class)],
            'verification_status' => ['sometimes', 'nullable', Rule::enum(LocationVerificationStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
