<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenancy\DTOs\UpdateBranchData;
use App\Domain\Tenancy\Enums\LocationVerificationStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateBranch
{
    public function handle(Branch $branch, UpdateBranchData $data, Organization $organization, User $actor): Branch
    {
        return DB::transaction(function () use ($branch, $data, $organization, $actor): Branch {
            $before = $branch->only([
                'name',
                'address_line_1',
                'address_line_2',
                'barangay',
                'city_municipality',
                'province',
                'postal_code',
                'country',
                'phone',
                'latitude',
                'longitude',
                'location_source',
                'verification_status',
            ]);

            if ($data->attributes !== []) {
                $branch->fill($data->attributes);
            }

            if ($data->latitude !== null && $data->longitude !== null) {
                $branch->latitude = $data->latitude;
                $branch->longitude = $data->longitude;
                $branch->location_source = $data->locationSource;
                $branch->location_confirmed_at = now();
                // A moved pin must be re-verified by a platform admin.
                $branch->verification_status = LocationVerificationStatus::Declared;
            }

            if ($branch->isDirty()) {
                $branch->save();
            }

            if ($data->latitude !== null && $data->longitude !== null) {
                DB::statement(
                    'UPDATE pharmacy_branches SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
                    [$data->longitude, $data->latitude, $branch->getKey()],
                );
            }

            if ($data->hours !== null) {
                $branch->hours()->delete();
                $branch->hours()->createMany(array_map(
                    static fn (array $hour): array => [
                        'day_of_week' => $hour['day_of_week'],
                        'opens_at' => $hour['opens_at'] ?? null,
                        'closes_at' => $hour['closes_at'] ?? null,
                        'is_closed' => (bool) ($hour['is_closed'] ?? false),
                    ],
                    $data->hours,
                ));
            }

            $branch->refresh()->load('hours');

            AuditLog::record(
                $actor,
                AuditAction::BRANCH_UPDATED,
                $branch,
                $before,
                $branch->only(array_keys($before)),
                $organization,
            );

            return $branch;
        });
    }
}
