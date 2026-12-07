<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Exceptions\OrganizationActivationException;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateOrganizationStatus
{
    public function handle(Organization $organization, OrganizationStatus $status, User $actor): Organization
    {
        if ($status === OrganizationStatus::Active && $organization->status !== OrganizationStatus::Active) {
            $ownerMembership = Membership::query()
                ->with('user')
                ->where('organization_id', $organization->getKey())
                ->where('role', TenantRole::Owner->value)
                ->first();

            if ($ownerMembership?->user?->email_verified_at === null) {
                throw new OrganizationActivationException(
                    'The organization owner must verify their email before the organization can be activated.',
                );
            }
        }

        return DB::transaction(function () use ($organization, $status, $actor): Organization {
            $before = $organization->status->value;

            $organization->status = $status;
            $organization->save();

            AuditLog::record(
                $actor,
                AuditAction::ORGANIZATION_STATUS_CHANGED,
                $organization,
                ['status' => $before],
                ['status' => $status->value],
                $organization,
            );

            return $organization;
        });
    }
}
