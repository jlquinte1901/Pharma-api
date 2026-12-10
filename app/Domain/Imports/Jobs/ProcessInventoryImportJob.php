<?php

declare(strict_types=1);

namespace App\Domain\Imports\Jobs;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Imports\Actions\PreviewInventoryImport;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

final class ProcessInventoryImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly string $importId) {}

    public function handle(PreviewInventoryImport $preview): void
    {
        $import = InventoryImport::query()
            ->withoutGlobalScope('organization')
            ->find($this->importId);

        if ($import === null) {
            return;
        }

        try {
            $preview->handle($import);
        } catch (\Throwable $exception) {
            $import->forceFill([
                'status' => ImportStatus::Failed,
                'failure_message' => Str::limit($exception->getMessage(), 1000),
            ])->save();

            $actor = $import->uploaded_by !== null
                ? User::query()->find($import->uploaded_by)
                : null;
            $organization = Organization::query()->find($import->organization_id);

            AuditLog::record(
                $actor,
                AuditAction::IMPORT_FAILED,
                $import,
                [],
                ['message' => Str::limit($exception->getMessage(), 500)],
                $organization,
            );
        }
    }
}
