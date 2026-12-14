<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Enums\MedicineStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Inventory\Actions\CreateInventoryItem;
use App\Domain\Inventory\Actions\SetInventoryPublication;
use App\Domain\Inventory\DTOs\CreateInventoryItemData;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Actions\AddOrganizationMember;
use App\Domain\Tenancy\Actions\AssignStaffToBranch;
use App\Domain\Tenancy\Actions\CreateBranch;
use App\Domain\Tenancy\Actions\CreateOrganization;
use App\Domain\Tenancy\DTOs\CreateBranchData;
use App\Domain\Tenancy\DTOs\CreateOrganizationData;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Laravel\Fortify\Fortify;

final class DiscoveryDemoSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, email: string, staff_email: string, branches: array<int, array{name: string, lat: float, lng: float}>}>
     */
    private const array PHARMACIES = [
        [
            'name' => 'Demo Pharmacy',
            'email' => 'demo-owner@pharmaspot.local',
            'staff_email' => 'demo-staff@pharmaspot.local',
            'branches' => [
                ['name' => 'Demo Pharmacy - Downtown', 'lat' => 8.4851, 'lng' => 124.6472],
                ['name' => 'Demo Pharmacy - Divisoria', 'lat' => 8.4772, 'lng' => 124.6460],
                ['name' => 'Demo Pharmacy - Uptown', 'lat' => 8.5000, 'lng' => 124.6500],
            ],
        ],
        [
            'name' => 'CarePoint Pharmacy',
            'email' => 'carepoint-owner@pharmaspot.local',
            'staff_email' => 'carepoint-staff@pharmaspot.local',
            'branches' => [
                ['name' => 'CarePoint - Gusa', 'lat' => 8.4900, 'lng' => 124.6600],
                ['name' => 'CarePoint - Lapasan', 'lat' => 8.4700, 'lng' => 124.6400],
                ['name' => 'CarePoint - Carmen', 'lat' => 8.4800, 'lng' => 124.6300],
            ],
        ],
        [
            'name' => 'MediLink Pharmacy',
            'email' => 'medilink-owner@pharmaspot.local',
            'staff_email' => 'medilink-staff@pharmaspot.local',
            'branches' => [
                ['name' => 'MediLink - Center', 'lat' => 8.4825, 'lng' => 124.6385],
                ['name' => 'MediLink - Bulua', 'lat' => 8.5104, 'lng' => 124.6156],
                ['name' => 'MediLink - Kauswagan', 'lat' => 8.5125, 'lng' => 124.6060],
            ],
        ],
    ];

    /**
     * @var array<int, string>
     */
    private const string DEMO_TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

    private const array PREFERRED_MEDICINES = [
        'Paracetamol',
        'Ibuprofen',
        'Mefenamic Acid',
        'Cetirizine',
        'Loratadine',
        'Amoxicillin',
        'Azithromycin',
        'Ciprofloxacin',
        'Metformin',
        'Losartan',
        'Amlodipine',
        'Salbutamol',
        'Omeprazole',
        'Ascorbic Acid',
        'Aspirin',
        'Diclofenac',
        'Lagundi',
        'Carbocisteine',
        'Montelukast',
        'Simvastatin',
    ];

    public function run(): void
    {
        $preferred = Medicine::query()
            ->with('ingredients')
            ->where('status', MedicineStatus::Active->value)
            ->whereIn('normalized_name', array_map('mb_strtolower', self::PREFERRED_MEDICINES))
            ->orderBy('generic_name')
            ->get();

        $others = Medicine::query()
            ->with('ingredients')
            ->where('status', MedicineStatus::Active->value)
            ->whereNotIn('id', $preferred->pluck('id'))
            ->orderBy('generic_name')
            ->limit(max(0, 100 - $preferred->count()))
            ->get();

        $medicines = $preferred->concat($others)->unique('id')->take(100)->values();

        if ($medicines->count() < 100) {
            $this->command?->warn('Catalog has fewer than 100 active medicines; demo stock will be smaller.');
        }

        foreach (self::PHARMACIES as $definition) {
            $owner = $this->owner($definition['email'], $definition['name'].' Owner');
            $this->enableDemoTwoFactor($owner);

            $organization = Organization::query()->where('name', $definition['name'])->first();

            if ($organization === null) {
                $organization = app(CreateOrganization::class)->handle(new CreateOrganizationData(
                    name: $definition['name'],
                    owner: $owner,
                    declaredBusinessName: $definition['name'],
                    declaredAddress: 'Cagayan de Oro, Misamis Oriental',
                    declaredPhone: '+639170000000',
                    declaredEmail: $definition['email'],
                    status: OrganizationStatus::Active,
                ));
            }

            if ($organization->inventoryItems()->exists()) {
                continue;
            }

            $branches = [];

            foreach ($definition['branches'] as $branchDefinition) {
                $branches[] = $this->branch(
                    $organization,
                    $owner,
                    $branchDefinition['name'],
                    $branchDefinition['lat'],
                    $branchDefinition['lng'],
                );
            }

            $this->seedStock($organization, $owner, $branches, $medicines);
            $this->staff($organization, $owner, $branches[0], $definition['staff_email']);
        }
    }

    private function enableDemoTwoFactor(User $owner): void
    {
        if (! app()->isLocal() || $owner->hasEnabledTwoFactorAuthentication()) {
            return;
        }

        $owner->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt(self::DEMO_TOTP_SECRET),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode([
                'demo-recovery-1',
                'demo-recovery-2',
                'demo-recovery-3',
            ], JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ])->save();
    }

    private function staff(
        Organization $organization,
        User $owner,
        Branch $branch,
        string $email,
    ): void {
        $staff = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $organization->name.' Staff',
                'password' => 'password',
                'email_verified_at' => now(),
                'status' => UserStatus::Active,
            ],
        );

        if (! $staff->memberships()->where('organization_id', $organization->getKey())->exists()) {
            app(AddOrganizationMember::class)->handle(
                $organization,
                $staff,
                TenantRole::Staff,
                $owner,
            );
        }

        if (! $branch->assignments()->where('user_id', $staff->getKey())->exists()) {
            app(AssignStaffToBranch::class)->handle($branch, $organization, $staff, $owner);
        }
    }

    private function owner(string $email, string $name): User
    {
        return User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
                'status' => UserStatus::Active,
            ],
        );
    }

    private function branch(
        Organization $organization,
        User $owner,
        string $name,
        float $latitude,
        float $longitude,
    ): Branch {
        $existing = Branch::query()
            ->where('organization_id', $organization->getKey())
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return app(CreateBranch::class)->handle(
            $organization,
            new CreateBranchData(
                name: $name,
                addressLine1: 'Demo Street',
                cityMunicipality: 'Cagayan de Oro',
                province: 'Misamis Oriental',
                latitude: $latitude,
                longitude: $longitude,
                locationSource: LocationSource::PinAdjusted,
                postalCode: '9000',
                phone: '+639170000000',
                status: BranchStatus::Active,
                hours: [
                    ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '18:00'],
                    ['day_of_week' => 2, 'opens_at' => '08:00', 'closes_at' => '18:00'],
                    ['day_of_week' => 3, 'opens_at' => '08:00', 'closes_at' => '18:00'],
                    ['day_of_week' => 4, 'opens_at' => '08:00', 'closes_at' => '18:00'],
                    ['day_of_week' => 5, 'opens_at' => '08:00', 'closes_at' => '18:00'],
                    ['day_of_week' => 6, 'opens_at' => '08:00', 'closes_at' => '12:00'],
                    ['day_of_week' => 7, 'is_closed' => true],
                ],
            ),
            $owner,
        );
    }

    /**
     * @param  array<int, Branch>  $branches
     * @param  Collection<int, Medicine>  $medicines
     */
    private function seedStock(
        Organization $organization,
        User $owner,
        array $branches,
        Collection $medicines,
    ): void {
        $publishedAt = now();

        foreach ($medicines->values() as $index => $medicine) {
            $branch = $branches[$index % count($branches)];
            $quantity = match (true) {
                $index % 13 === 0 => 0,
                $index % 7 === 0 => 4,
                default => 20 + (($index * 17) % 180),
            };
            $confirmedAt = match ($index % 4) {
                0 => now()->subHours(2),
                1 => now()->subDay(),
                2 => now()->subDays(3),
                default => now()->subDays(10),
            };

            $item = app(CreateInventoryItem::class)->handle(
                $organization,
                $branch,
                new CreateInventoryItemData(
                    localName: $medicine->generic_name.' '.$medicine->dosage_form,
                    unit: $this->unitFor($medicine),
                    quantity: $quantity,
                    sku: sprintf('DEMO-%s-%03d', substr($branch->getKey(), -6), $index + 1),
                    price: number_format(2 + (($index * 7) % 480) / 10, 2, '.', ''),
                    lowStockThreshold: 10 + ($index % 3) * 5,
                    medicineId: $medicine->getKey(),
                ),
                $owner,
            );

            InventoryItem::query()->whereKey($item->getKey())->update([
                'last_stock_confirmed_at' => $confirmedAt,
            ]);

            if ($index % 9 !== 0) {
                app(SetInventoryPublication::class)->handle(
                    $branch,
                    [$item->getKey()],
                    true,
                    $owner,
                );

                PublicListing::query()
                    ->where('inventory_item_id', $item->getKey())
                    ->update([
                        'last_stock_confirmed_at' => $confirmedAt,
                        'published_at' => $publishedAt,
                    ]);
            }
        }
    }

    private function unitFor(Medicine $medicine): string
    {
        return match ($medicine->dosage_form) {
            'tablet', 'capsule' => $medicine->dosage_form,
            'syrup', 'suspension', 'solution', 'drops', 'injection' => 'bottle',
            default => 'piece',
        };
    }
}
