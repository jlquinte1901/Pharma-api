<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Tenancy\Enums\BranchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateBranchStatusRequest extends FormRequest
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
                Rule::in([BranchStatus::Active->value, BranchStatus::Suspended->value]),
            ],
        ];
    }
}
