<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

final class StoreCatalogSuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suggestCatalog', $this->route('organization')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proposed_name' => ['required', 'string', 'max:200'],
            'strength' => ['required', 'string', 'max:50'],
            'dosage_form' => ['required', 'string', 'max:50'],
            'brand' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'proposed_name' => trim((string) $this->input('proposed_name')),
            'strength' => trim((string) $this->input('strength')),
            'dosage_form' => trim((string) $this->input('dosage_form')),
        ]);
    }
}
