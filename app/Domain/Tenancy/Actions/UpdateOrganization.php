<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

final class UpdateOrganization
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Organization $organization, array $attributes, ?User $actor = null): Organization
    {
        $organization->fill($attributes);

        if (! $organization->isDirty()) {
            return $organization;
        }

        $before = $organization->getOriginal();
        $organization->save();

        AuditLog::record(
            $actor,
            AuditAction::ORGANIZATION_UPDATED,
            $organization,
            array_intersect_key($before, $organization->getChanges()),
            $organization->getChanges(),
            $organization,
        );

        return $organization;
    }
}
