<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Models\InventoryImportRow;
use App\Domain\Imports\Support\ImportStateMachine;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class LoadInventoryImport
{
    public function __construct(
        private readonly ApplyInventoryImportRow $applyRow,
        private readonly ImportStateMachine $stateMachine,
    ) {}

    public function handle(string $importId, User $actor): InventoryImport
    {
        $import = InventoryImport::query()
            ->withoutGlobalScope('organization')
            ->findOrFail($importId);

        if ($import->status === ImportStatus::Completed) {
            return $import;
        }

        $organization = Organization::query()->findOrFail($import->organization_id);
        $import = $this->stateMachine->transition($import, ImportStatus::Loading);

        try {
            InventoryImportRow::query()
                ->where('import_id', $import->getKey())
                ->whereIn('action', [ImportRowAction::Create->value, ImportRowAction::Update->value])
                ->orderBy('row_number')
                ->chunk((int) config('imports.chunk_size', 250), function ($rows) use ($import, $actor): void {
                    DB::transaction(function () use ($import, $rows, $actor): void {
                        foreach ($rows as $row) {
                            $this->applyRow->handle($import, $row, $actor);
                        }
                    });
                });

            if ($import->mode === ImportMode::Snapshot && $import->reject_count === 0) {
                $this->markAbsentItems($import);
            }

            $import = $this->stateMachine->transition($import, ImportStatus::Completed, [
                'completed_at' => now(),
                'failure_message' => null,
            ]);

            AuditLog::record(
                $actor,
                AuditAction::IMPORT_COMPLETED,
                $import,
                [],
                [
                    'create' => $import->create_count,
                    'update' => $import->update_count,
                    'skip' => $import->skip_count,
                    'reject' => $import->reject_count,
                ],
                $organization,
            );

            return $import;
        } catch (\Throwable $exception) {
            $import->forceFill([
                'status' => ImportStatus::Failed,
                'failure_message' => mb_substr($exception->getMessage(), 0, 1000),
            ])->save();

            AuditLog::record(
                $actor,
                AuditAction::IMPORT_FAILED,
                $import,
                [],
                ['message' => mb_substr($exception->getMessage(), 0, 500)],
                $organization,
            );

            return $import->refresh();
        }
    }

    private function markAbsentItems(InventoryImport $import): void
    {
        $seenIds = InventoryImportRow::query()
            ->where('import_id', $import->getKey())
            ->whereNotNull('inventory_item_id')
            ->pluck('inventory_item_id');

        InventoryItem::query()
            ->where('organization_id', $import->organization_id)
            ->where('branch_id', $import->branch_id)
            ->whereNotIn('id', $seenIds)
            ->whereNull('not_in_latest_snapshot_at')
            ->update(['not_in_latest_snapshot_at' => now()]);
    }
}
