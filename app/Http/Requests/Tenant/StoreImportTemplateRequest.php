<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Tenancy\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreImportTemplateRequest extends FormRequest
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
        /** @var Branch $branch */
        $branch = $this->route('branch');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('import_templates', 'name')
                    ->where('organization_id', $branch->organization_id)
                    ->where('branch_id', $branch->getKey()),
            ],
            'mapping' => ['required', 'array', 'min:1'],
            'mapping.*' => ['integer', 'min:0', 'max:500'],
        ];
    }
}
