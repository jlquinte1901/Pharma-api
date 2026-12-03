<?php

declare(strict_types=1);

use App\Domain\Tenancy\Actions\AddOrganizationMember;
use App\Domain\Tenancy\Actions\CreateOrganization;
use App\Domain\Tenancy\DTOs\CreateOrganizationData;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Isolation');

/**
 * @return array{0: Organization, 1: User, 2: Membership}
 */
function tenantWithOwner(?User $owner = null, string $name = 'Reyes Pharmacy'): array
{
    $owner ??= User::factory()->create();

    $organization = app(CreateOrganization::class)->handle(new CreateOrganizationData(
        name: $name,
        owner: $owner,
        status: OrganizationStatus::Active,
    ));

    $membership = Membership::query()
        ->withoutGlobalScope('organization')
        ->where('organization_id', $organization->getKey())
        ->where('user_id', $owner->getKey())
        ->firstOrFail();

    return [$organization, $owner, $membership];
}

/**
 * @return array{0: User, 1: Membership}
 */
function tenantWithStaff(Organization $organization, ?User $staff = null): array
{
    $staff ??= User::factory()->create();

    $membership = app(AddOrganizationMember::class)->handle(
        $organization,
        $staff,
        TenantRole::Staff,
    );

    return [$staff, $membership];
}

/**
 * @template TReturn
 *
 * @param  Closure(): TReturn  $callback
 * @return TReturn
 */
function withTenantContext(Organization $organization, Closure $callback): mixed
{
    return app(TenantContext::class)->run($organization, $callback);
}
