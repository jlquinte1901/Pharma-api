<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\Branch;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('enforces the branch organization composite key', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$organizationB] = tenantWithOwner(null, 'Beta Pharmacy');

    $branchA = branchFor($organizationA, $ownerA);

    expect(function () use ($organizationB, $branchA, $ownerA): void {
        DB::table('branch_assignments')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $organizationB->getKey(),
            'branch_id' => $branchA->getKey(),
            'user_id' => $ownerA->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    })->toThrow(QueryException::class);
});

it('scopes branches to the active organization', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    [$organizationB, $ownerB] = tenantWithOwner(null, 'Beta Pharmacy');

    branchFor($organizationA, $ownerA);
    branchFor($organizationB, $ownerB);

    expect(Branch::query()->withoutGlobalScope('organization')->count())->toBe(2)
        ->and(withTenantContext($organizationA, fn (): int => Branch::query()->count()))->toBe(1)
        ->and(withTenantContext($organizationB, fn (): int => Branch::query()->count()))->toBe(1);
});
