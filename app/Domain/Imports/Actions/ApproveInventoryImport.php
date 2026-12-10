<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Jobs\LoadInventoryImportJob;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Support\ImportStateMachine;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class ApproveInventoryImport
{
    public function __construct(private readonly ImportStateMachine $stateMachine) {}

    public function handle(
        Organization $organization,
        InventoryImport $import,
        User $actor,
        bool $force = false,
    ): InventoryImport {
        if ($import->organization_id !== $organization->getKey()) {
            abort(404);
        }

        if (! $force) {
            $alreadyApplied = InventoryImport::query()
                ->where('organization_id', $organization->getKey())
                ->where('branch_id', $import->branch_id)
                ->where('mode', $import->mode->value)
                ->where('file_hash', $import->file_hash)
                ->whereKeyNot($import->getKey())
                ->whereIn('status', [
                    ImportStatus::Approved->value,
                    ImportStatus::Loading->value,
                    ImportStatus::Completed->value,
                ])
                ->exists();

            if ($alreadyApplied) {
                throw ValidationException::withMessages([
                    'file' => ['This file has already been applied to this branch. Pass force=true to intentionally apply it again.'],
                ]);
            }
        }

        $import = $this->stateMachine->transition($import, ImportStatus::Approved, [
            'approved_at' => now(),
        ]);

        LoadInventoryImportJob::dispatch($import->getKey(), $actor->getKey());

        return $import->refresh();
    }
}
