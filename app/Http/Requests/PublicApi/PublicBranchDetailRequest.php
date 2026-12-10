<?php

declare(strict_types=1);

namespace App\Http\Requests\PublicApi;

use Illuminate\Foundation\Http\FormRequest;

final class PublicBranchDetailRequest extends FormRequest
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
            'medicine_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }
}
