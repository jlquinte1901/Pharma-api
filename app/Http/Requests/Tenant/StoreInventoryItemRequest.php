<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [InventoryItem::class, $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Branch $branch */
        $branch = $this->route('branch');

        return [
            'local_name' => ['required', 'string', 'max:200'],
            'sku' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('inventory_items', 'sku')->where('branch_id', $branch->getKey()),
            ],
            'unit' => ['required', 'string', 'max:32'],
            'quantity' => ['required', 'integer', 'min:0', 'max:10000000'],
            'price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'availability_mode' => ['sometimes', Rule::enum(AvailabilityMode::class)],
            'manual_status' => [
                'nullable',
                Rule::enum(Availability::class),
                'required_if:availability_mode,status_only',
            ],
            'medicine_id' => ['nullable', 'uuid', Rule::exists('medicines', 'id'), 'required_with:product_id'],
            'product_id' => ['nullable', 'uuid', Rule::exists('medicine_products', 'id')],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $productId = $this->input('product_id');
                $medicineId = $this->input('medicine_id');

                if (! is_string($productId) || ! is_string($medicineId)) {
                    return;
                }

                $product = MedicineProduct::query()->find($productId);

                if ($product !== null && $product->medicine_id !== $medicineId) {
                    $validator->errors()->add(
                        'product_id',
                        'The selected product does not belong to the selected medicine.',
                    );
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'local_name' => trim((string) $this->input('local_name')),
            'sku' => $this->filled('sku') ? trim((string) $this->input('sku')) : null,
            'unit' => trim((string) $this->input('unit')),
        ]);
    }
}
