<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Catalog\Enums\MedicineStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMedicineRequest extends FormRequest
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
            'generic_name' => ['sometimes', 'string', 'max:200'],
            'dosage_form' => ['sometimes', 'string', 'max:50'],
            'ingredients' => ['sometimes', 'array', 'min:1'],
            'ingredients.*.name' => ['required_with:ingredients', 'string', 'max:200'],
            'ingredients.*.value' => ['required_with:ingredients', 'numeric', 'gt:0'],
            'ingredients.*.unit' => ['required_with:ingredients', 'string', 'max:30'],
            'is_prescription_only' => ['sometimes', 'nullable', 'boolean'],
            'status' => ['sometimes', Rule::enum(MedicineStatus::class)],
        ];
    }
}
