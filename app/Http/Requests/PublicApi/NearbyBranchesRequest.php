<?php

declare(strict_types=1);

namespace App\Http\Requests\PublicApi;

use App\Domain\Platform\Support\PlatformSettings;
use Illuminate\Foundation\Http\FormRequest;

final class NearbyBranchesRequest extends FormRequest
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
        $maxRadius = (int) app(PlatformSettings::class)->all()['radius.max_km'];

        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['sometimes', 'numeric', 'min:0.5', 'max:'.$maxRadius],
        ];
    }
}
