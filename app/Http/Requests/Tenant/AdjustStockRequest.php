<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Inventory\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('adjust', [$this->route('item'), $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => [
                'required',
                'string',
                Rule::in([
                    MovementType::Receipt->value,
                    MovementType::SaleAdjustment->value,
                    MovementType::Damage->value,
                    MovementType::Correction->value,
                ]),
            ],
            'quantity_delta' => ['nullable', 'integer', 'between:-10000000,10000000', 'required_without:set_quantity'],
            'set_quantity' => ['nullable', 'integer', 'min:0', 'max:10000000', 'required_without:quantity_delta'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('quantity_delta') && $this->filled('set_quantity')) {
                    $validator->errors()->add(
                        'quantity_delta',
                        'Provide either quantity_delta or set_quantity, not both.',
                    );
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => $this->filled('reason') ? trim((string) $this->input('reason')) : null,
        ]);
    }
}
