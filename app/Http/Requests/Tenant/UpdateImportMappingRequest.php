<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateImportMappingRequest extends FormRequest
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
            'mapping' => ['required', 'array', 'min:1'],
            'mapping.*' => ['integer', 'min:0', 'max:500'],
        ];
    }
}
