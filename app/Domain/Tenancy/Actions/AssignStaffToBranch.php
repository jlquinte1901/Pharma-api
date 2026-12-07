<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AssignStaffToBranch
{
    public function handle(Branch $branch, Organization $organization, User $staff, ?User $actor = null): BranchAssignment
    {
        return DB::transaction(function () use ($branch, $organization, $staff, $actor): BranchAssignment {
            $assignment = BranchAssignment::query()->create([
                'organization_id' => $branch->organization_id,
                'branch_id' => $branch->getKey(),
                'user_id' => $staff->getKey(),
            ]);

            AuditLog::record(
                $actor,
                AuditAction::BRANCH_ASSIGNMENT_CREATED,
                $assignment,
                [],
                ['branch_id' => $branch->getKey(), 'user_id' => $staff->getKey()],
                $organization,
            );

            return $assignment->load(['branch', 'user']);
        });
    }
}
