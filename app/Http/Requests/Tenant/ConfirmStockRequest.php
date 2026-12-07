<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('confirm', [$this->route('item'), $this->route('branch')]) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
