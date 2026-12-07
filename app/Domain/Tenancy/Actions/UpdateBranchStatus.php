<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateBranchStatus
{
    public function handle(Branch $branch, BranchStatus $status, User $actor): Branch
    {
        return DB::transaction(function () use ($branch, $status, $actor): Branch {
            $organization = Organization::query()->findOrFail($branch->organization_id);
            $before = $branch->status->value;

            $branch->status = $status;
            $branch->save();

            AuditLog::record(
                $actor,
                AuditAction::BRANCH_STATUS_CHANGED,
                $branch,
                ['status' => $before],
                ['status' => $status->value],
                $organization,
            );

            return $branch;
        });
    }
}
