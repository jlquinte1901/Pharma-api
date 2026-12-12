<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProductRequest extends FormRequest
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
            'brand_name' => ['sometimes', 'string', 'max:200'],
            'manufacturer' => ['sometimes', 'nullable', 'string', 'max:200'],
            'pack_size' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000'],
            'pack_unit' => ['sometimes', 'nullable', 'string', 'max:32'],
            'barcode' => [
                'sometimes',
                'nullable',
                'string',
                'max:64',
                Rule::unique('medicine_products', 'barcode')->ignore($this->route('product')),
            ],
            'status' => ['sometimes', Rule::enum(ProductStatus::class)],
        ];
    }
}
