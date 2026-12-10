<?php

declare(strict_types=1);

namespace App\Domain\Imports\Support;

use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use Illuminate\Validation\ValidationException;

final class ImportStateMachine
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function transition(InventoryImport $import, ImportStatus $next, array $attributes = []): InventoryImport
    {
        if (! $import->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot move import from {$import->status->value} to {$next->value}."],
            ]);
        }

        $import->forceFill([...$attributes, 'status' => $next])->save();

        return $import->refresh();
    }
}
