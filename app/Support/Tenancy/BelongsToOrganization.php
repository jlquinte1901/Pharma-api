<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Scopes every tenant-owned model to the active organization.
 *
 * The scope is intentionally a no-op when no tenant context is active (for
 * example during authentication, queued work, or platform admin queries).
 * Tenant routes always establish the context through EnsureOrganizationMembership.
 */
trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $builder): void {
            $organizationId = app(TenantContext::class)->organizationId();

            if ($organizationId !== null) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('organization_id'),
                    $organizationId,
                );
            }
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('organization_id') === null) {
                $model->setAttribute(
                    'organization_id',
                    app(TenantContext::class)->organizationId(),
                );
            }
        });
    }
}
