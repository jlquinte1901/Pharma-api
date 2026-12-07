<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Inventory\Enums\Freshness;
use App\Domain\Inventory\Enums\MatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class InventoryIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('branch')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'match_status' => ['sometimes', Rule::enum(MatchStatus::class)],
            'low_stock' => ['sometimes', Rule::in(['true', 'false', '1', '0'])],
            'published' => ['sometimes', Rule::in(['true', 'false', '1', '0'])],
            'freshness' => ['sometimes', Rule::enum(Freshness::class)],
            'not_in_snapshot' => ['sometimes', Rule::in(['true', 'false', '1', '0'])],
            'sort' => ['sometimes', 'string', Rule::in([
                'local_name',
                '-local_name',
                'quantity',
                '-quantity',
                'last_stock_confirmed_at',
                '-last_stock_confirmed_at',
            ])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => $this->filled('search') ? trim((string) $this->input('search')) : null,
        ]);
    }
}
