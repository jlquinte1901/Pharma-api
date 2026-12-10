<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

final class ApproveInventoryImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('approve', [$this->route('import'), $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'force' => ['sometimes', 'boolean'],
        ];
    }
}
