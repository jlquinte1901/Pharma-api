<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Catalog\Enums\SuggestionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CatalogSuggestionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewCatalogSuggestions', $this->route('organization')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(SuggestionStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
