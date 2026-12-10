<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Inventory\Enums\MatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ImportRowIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view', [$this->route('import'), $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['sometimes', 'nullable', Rule::enum(ImportRowAction::class)],
            'match_status' => ['sometimes', 'nullable', Rule::enum(MatchStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
