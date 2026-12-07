<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\DTOs\CreateBranchData;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateBranch
{
    public function handle(Organization $organization, CreateBranchData $data, User $actor): Branch
    {
        return DB::transaction(function () use ($organization, $data, $actor): Branch {
            $branch = Branch::query()->create([
                'organization_id' => $organization->getKey(),
                'name' => $data->name,
                'status' => $data->status,
                'address_line_1' => $data->addressLine1,
                'address_line_2' => $data->addressLine2,
                'barangay' => $data->barangay,
                'city_municipality' => $data->cityMunicipality,
                'province' => $data->province,
                'postal_code' => $data->postalCode,
                'country' => $data->country,
                'phone' => $data->phone,
                'latitude' => $data->latitude,
                'longitude' => $data->longitude,
                'location_source' => $data->locationSource,
                'location_confirmed_at' => now(),
                'verification_status' => $data->verificationStatus,
            ]);

            $this->setLocation($branch, $data->latitude, $data->longitude);
            $this->replaceHours($branch, $data->hours);

            $branch->refresh()->load('hours');

            AuditLog::record(
                $actor,
                AuditAction::BRANCH_CREATED,
                $branch,
                [],
                $branch->only(['name', 'status', 'city_municipality', 'province', 'latitude', 'longitude', 'verification_status']),
                $organization,
            );

            return $branch;
        });
    }

    /**
     * @param  array<int, array{day_of_week: int, opens_at?: string|null, closes_at?: string|null, is_closed?: bool}>  $hours
     */
    private function replaceHours(Branch $branch, array $hours): void
    {
        $branch->hours()->createMany(array_map(
            static fn (array $hour): array => [
                'day_of_week' => $hour['day_of_week'],
                'opens_at' => $hour['opens_at'] ?? null,
                'closes_at' => $hour['closes_at'] ?? null,
                'is_closed' => (bool) ($hour['is_closed'] ?? false),
            ],
            $hours,
        ));
    }

    private function setLocation(Branch $branch, float $latitude, float $longitude): void
    {
        DB::statement(
            'UPDATE pharmacy_branches SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
            [$longitude, $latitude, $branch->getKey()],
        );
    }
}
