<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Catalog\Models\MedicineProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class MatchInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('match', [$this->route('item'), $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'medicine_id' => ['required', 'uuid', Rule::exists('medicines', 'id')],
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
}
