<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Support\ImportStateMachine;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

final class CancelInventoryImport
{
    public function __construct(private readonly ImportStateMachine $stateMachine) {}

    public function handle(Organization $organization, InventoryImport $import, User $actor): InventoryImport
    {
        if ($import->organization_id !== $organization->getKey()) {
            abort(404);
        }

        $import = $this->stateMachine->transition($import, ImportStatus::Cancelled, [
            'cancelled_at' => now(),
        ]);

        AuditLog::record(
            $actor,
            AuditAction::IMPORT_CANCELLED,
            $import,
            [],
            ['status' => ImportStatus::Cancelled->value],
            $organization,
        );

        return $import;
    }
}
