<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;
use App\Domain\Tenancy\Exceptions\BranchLocationMissingException;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class VerifyBranchLocation
{
    public function handle(Branch $branch, User $actor): Branch
    {
        if ($branch->latitude === null || $branch->longitude === null) {
            throw new BranchLocationMissingException('The branch has no confirmed location to verify.');
        }

        return DB::transaction(function () use ($branch, $actor): Branch {
            $organization = Organization::query()->findOrFail($branch->organization_id);
            $before = $branch->verification_status->value;

            $branch->verification_status = LocationVerificationStatus::Verified;
            $branch->save();

            AuditLog::record(
                $actor,
                AuditAction::BRANCH_LOCATION_VERIFIED,
                $branch,
                ['verification_status' => $before],
                ['verification_status' => LocationVerificationStatus::Verified->value],
                $organization,
            );

            return $branch;
        });
    }
}
