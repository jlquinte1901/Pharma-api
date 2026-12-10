<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Jobs\ProcessInventoryImportJob;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UploadInventoryImport
{
    public function handle(
        Organization $organization,
        Branch $branch,
        UploadedFile $file,
        ImportMode $mode,
        User $actor,
    ): InventoryImport {
        if ($branch->organization_id !== $organization->getKey()) {
            abort(404);
        }

        $importId = (string) Str::uuid();
        $extension = mb_strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs(
            "imports/{$organization->getKey()}/{$branch->getKey()}",
            "{$importId}.{$extension}",
            (string) config('imports.disk', 'local'),
        );

        $import = DB::transaction(function () use ($organization, $branch, $file, $mode, $actor, $importId, $path, $extension): InventoryImport {
            $import = InventoryImport::query()->create([
                'id' => $importId,
                'organization_id' => $organization->getKey(),
                'branch_id' => $branch->getKey(),
                'uploaded_by' => $actor->getKey(),
                'mode' => $mode,
                'status' => ImportStatus::Uploaded,
                'file_hash' => hash_file('sha256', $file->getRealPath()) ?: '',
                'file_path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize() ?: 0,
            ]);

            AuditLog::record(
                $actor,
                AuditAction::IMPORT_UPLOADED,
                $import,
                [],
                [
                    'mode' => $mode->value,
                    'filename' => $file->getClientOriginalName(),
                    'extension' => $extension,
                ],
                $organization,
            );

            return $import;
        });

        ProcessInventoryImportJob::dispatch($import->getKey());

        return $import->refresh();
    }
}
