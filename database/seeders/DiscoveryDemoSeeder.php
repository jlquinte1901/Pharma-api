<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Inventory\Actions\CreateInventoryItem;
use App\Domain\Inventory\Actions\SetInventoryPublication;
use App\Domain\Inventory\DTOs\CreateInventoryItemData;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Actions\CreateBranch;
use App\Domain\Tenancy\Actions\CreateOrganization;
use App\Domain\Tenancy\DTOs\CreateBranchData;
use App\Domain\Tenancy\DTOs\CreateOrganizationData;
use App\Domain\Tenancy\Enums\BranchStatus;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Enums\UserStatus;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

final class DiscoveryDemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->firstOrCreate(
            ['email' => 'demo-owner@pharmaspot.local'],
            [
                'name' => 'Demo Pharmacy Owner',
                'password' => 'password',
                'email_verified_at' => now(),
                'status' => UserStatus::Active,
            ],
        );

        $organization = Organization::query()->where('name', 'Demo Pharmacy')->first();

        if ($organization === null) {
            $organization = app(CreateOrganization::class)->handle(new CreateOrganizationData(
                name: 'Demo Pharmacy',
                owner: $owner,
                status: OrganizationStatus::Active,
            ));
        }

        if ($organization->branches()->exists()) {
            return;
        }

        $paracetamol = $this->medicine('Paracetamol', 'tablet', 500, 'mg');
        $ibuprofen = $this->medicine('Ibuprofen', 'tablet', 200, 'mg');

        $downtown = $this->branch($organization, $owner, 'Demo Pharmacy - Downtown', 8.4851, 124.6472);
        $divisoria = $this->branch($organization, $owner, 'Demo Pharmacy - Divisoria', 8.4772, 124.6460);
        $uptown = $this->branch($organization, $owner, 'Demo Pharmacy - Uptown', 8.5000, 124.6500);
        $gusa = $this->branch($organization, $owner, 'Demo Pharmacy - Gusa', 8.4900, 124.6600);
        $lapasan = $this->branch($organization, $owner, 'Demo Pharmacy - Lapasan', 8.4700, 124.6400);
        $this->branch($organization, $owner, 'Demo Pharmacy - Carmen', 8.4800, 124.6300);

        $this->listing($organization, $owner, $downtown, $paracetamol, 100, 20);
        $this->listing($organization, $owner, $divisoria, $paracetamol, 10, 20);
        $this->listing($organization, $owner, $uptown, $paracetamol, 100, 20, now()->subDays(3));
        $this->listing($organization, $owner, $gusa, $paracetamol, 100, 20, now()->subDays(9));
        $this->listing($organization, $owner, $lapasan, $paracetamol, 0, 20);
        $this->listing($organization, $owner, $divisoria, $ibuprofen, 60, 10);
    }

    private function medicine(string $name, string $form, float $strength, string $unit): Medicine
    {
        $medicine = Medicine::query()
            ->where('normalized_name', mb_strtolower($name))
            ->where('dosage_form', $form)
            ->whereHas('ingredients', function ($query) use ($strength, $unit): void {
                $query->where('strength_value', $strength)
                    ->where('strength_unit', $unit);
            })
            ->first();

        if ($medicine === null) {
            throw new RuntimeException("Demo seed could not find {$name} {$strength} {$unit} {$form}.");
        }

        return $medicine;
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

    private function listing(
        Organization $organization,
        User $owner,
        Branch $branch,
        Medicine $medicine,
        int $quantity,
        int $lowStockThreshold,
        mixed $lastConfirmedAt = null,
    ): void {
        $item = app(CreateInventoryItem::class)->handle(
            $organization,
            $branch,
            new CreateInventoryItemData(
                localName: $medicine->generic_name.' '.$medicine->dosage_form,
                unit: 'tablet',
                quantity: $quantity,
                lowStockThreshold: $lowStockThreshold,
                medicineId: $medicine->getKey(),
            ),
            $owner,
        );

        app(SetInventoryPublication::class)->handle(
            $branch,
            [$item->getKey()],
            true,
            $owner,
        );

        if ($lastConfirmedAt !== null) {
            InventoryItem::query()->whereKey($item->getKey())->update([
                'last_stock_confirmed_at' => $lastConfirmedAt,
            ]);

            PublicListing::query()->where('inventory_item_id', $item->getKey())->update([
                'last_stock_confirmed_at' => $lastConfirmedAt,
            ]);
        }
    }
}
