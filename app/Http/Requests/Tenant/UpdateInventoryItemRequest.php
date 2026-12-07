<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', [$this->route('item'), $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Branch $branch */
        $branch = $this->route('branch');
        /** @var InventoryItem $item */
        $item = $this->route('item');

        return [
            'local_name' => ['sometimes', 'string', 'max:200'],
            'sku' => [
                'sometimes',
                'nullable',
                'string',
                'max:64',
                Rule::unique('inventory_items', 'sku')
                    ->where('branch_id', $branch->getKey())
                    ->ignore($item->getKey()),
            ],
            'unit' => ['sometimes', 'string', 'max:32'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'low_stock_threshold' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'availability_mode' => ['sometimes', Rule::enum(AvailabilityMode::class)],
            'manual_status' => [
                'nullable',
                Rule::enum(Availability::class),
                'required_if:availability_mode,status_only',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['local_name', 'sku', 'unit'] as $field) {
            if ($this->has($field)) {
                $trimmed[$field] = $this->filled($field) ? trim((string) $this->input($field)) : null;
            }
        }

        $this->merge($trimmed);
    }
}
