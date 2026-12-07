<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Tenancy\Enums\PlatformRole;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\BranchAssignment;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserStatus $status
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, Organization> $organizations
 * @property-read Collection<int, BranchAssignment> $branchAssignments
 * @property-read Collection<int, Branch> $assignedBranches
 */
#[Fillable(['name', 'email', 'password', 'status'])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUuids, Notifiable, TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'pharmacy_memberships')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function membershipFor(Organization $organization): ?Membership
    {
        return $this->memberships()
            ->where('organization_id', $organization->getKey())
            ->first();
    }

    /**
     * @return HasMany<BranchAssignment, $this>
     */
    public function branchAssignments(): HasMany
    {
        return $this->hasMany(BranchAssignment::class);
    }

    /**
     * @return BelongsToMany<Branch, $this>
     */
    public function assignedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_assignments')
            ->withTimestamps();
    }

    public function isPlatformAdmin(): bool
    {
        $tables = config('permission.table_names');

        return DB::table($tables['model_has_roles'])
            ->join($tables['roles'], $tables['roles'].'.id', '=', $tables['model_has_roles'].'.role_id')
            ->where($tables['model_has_roles'].'.model_type', self::class)
            ->where($tables['model_has_roles'].'.model_id', $this->getKey())
            ->where($tables['roles'].'.name', PlatformRole::Admin->value)
            ->where($tables['roles'].'.guard_name', 'web')
            ->where($tables['roles'].'.team_id', PlatformRole::TeamId)
            ->exists();
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }
}
