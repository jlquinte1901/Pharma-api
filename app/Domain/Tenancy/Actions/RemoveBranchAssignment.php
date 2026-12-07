<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RemoveBranchAssignment
{
    public function handle(BranchAssignment $assignment, Organization $organization, ?User $actor = null): void
    {
        DB::transaction(function () use ($assignment, $organization, $actor): void {
            $before = [
                'branch_id' => $assignment->branch_id,
                'user_id' => $assignment->user_id,
            ];

            AuditLog::record(
                $actor,
                AuditAction::BRANCH_ASSIGNMENT_REMOVED,
                $assignment,
                $before,
                [],
                $organization,
            );

            $assignment->delete();
        });
    }
}
