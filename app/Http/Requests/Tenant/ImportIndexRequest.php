<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ImportIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', [InventoryImport::class, $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'nullable', Rule::enum(ImportStatus::class)],
            'mode' => ['sometimes', 'nullable', Rule::enum(ImportMode::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
