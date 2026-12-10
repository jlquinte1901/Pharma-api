<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Models\InventoryImport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreInventoryImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [InventoryImport::class, $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:'.(int) config('imports.max_size_kb', 10240),
                'extensions:csv,xlsx,ods',
            ],
            'mode' => ['required', Rule::enum(ImportMode::class)],
        ];
    }
}
