<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Catalog\Models\MedicineProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MatchImportRowRequest extends FormRequest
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
            'medicine_id' => ['required', 'uuid', Rule::exists('medicines', 'id')],
            'product_id' => [
                'nullable',
                'uuid',
                Rule::exists('medicine_products', 'id'),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || $this->input('medicine_id') === null) {
                        return;
                    }

                    $product = MedicineProduct::query()->whereKey($value)->first();

                    if ($product !== null && $product->medicine_id !== $this->input('medicine_id')) {
                        $fail('The selected product does not belong to the selected medicine.');
                    }
                },
            ],
        ];
    }
}
