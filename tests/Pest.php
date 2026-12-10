<?php

declare(strict_types=1);

use App\Domain\Catalog\Actions\CreateMedicine;
use App\Domain\Catalog\DTOs\CreateMedicineData;
use App\Domain\Catalog\DTOs\MedicineIngredientData;
use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Enums\AliasStatus;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Medicine;
use App\Domain\Catalog\Models\MedicineAlias;
use App\Domain\Catalog\Models\MedicineProduct;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Inventory\Actions\CreateInventoryItem;
use App\Domain\Inventory\Actions\SetInventoryPublication;
use App\Domain\Inventory\DTOs\CreateInventoryItemData;
use App\Domain\Inventory\Enums\AvailabilityMode;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\PublicListing;
use App\Domain\Tenancy\Actions\AddOrganizationMember;
use App\Domain\Tenancy\Actions\CreateBranch;
use App\Domain\Tenancy\Actions\CreateOrganization;
use App\Domain\Tenancy\Actions\GrantPlatformAdmin;
use App\Domain\Tenancy\DTOs\CreateBranchData;
use App\Domain\Tenancy\DTOs\CreateOrganizationData;
use App\Domain\Tenancy\Enums\LocationSource;
use App\Domain\Tenancy\Enums\OrganizationStatus;
use App\Domain\Tenancy\Enums\TenantRole;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Isolation');

/**
 * @return array{0: Organization, 1: User, 2: Membership}
 */
function tenantWithOwner(?User $owner = null, string $name = 'Reyes Pharmacy', bool $withTwoFactor = true): array
{
    $owner ??= User::factory()->create();

    $organization = app(CreateOrganization::class)->handle(new CreateOrganizationData(
        name: $name,
        owner: $owner,
        status: OrganizationStatus::Active,
    ));

    if ($withTwoFactor) {
        $owner = enableTwoFactorForUser($owner);
    }

    $membership = Membership::query()
        ->withoutGlobalScope('organization')
        ->where('organization_id', $organization->getKey())
        ->where('user_id', $owner->getKey())
        ->firstOrFail();

    return [$organization, $owner, $membership];
}

/**
 * @param  array<int, array{name: string, value: float|int|string, unit: string}>  $ingredients
 */
function medicineFor(string $genericName, string $dosageForm, array $ingredients, ?bool $prescription = null): Medicine
{
    return app(CreateMedicine::class)->handle(new CreateMedicineData(
        genericName: $genericName,
        dosageForm: $dosageForm,
        ingredients: array_map(
            static fn (array $ingredient): MedicineIngredientData => new MedicineIngredientData(
                name: (string) $ingredient['name'],
                value: (float) $ingredient['value'],
                unit: (string) $ingredient['unit'],
            ),
            $ingredients,
        ),
        isPrescriptionOnly: $prescription,
    ));
}

function productFor(Medicine $medicine, string $brandName, ?int $packSize = null, ?string $packUnit = null): MedicineProduct
{
    return MedicineProduct::query()->create([
        'medicine_id' => $medicine->getKey(),
        'brand_name' => $brandName,
        'normalized_brand_name' => app(MedicineNormalizer::class)->normalizeName($brandName),
        'pack_size' => $packSize,
        'pack_unit' => $packUnit,
        'status' => ProductStatus::Active,
    ]);
}

function aliasFor(Medicine $medicine, string $alias): MedicineAlias
{
    return MedicineAlias::query()->create([
        'medicine_id' => $medicine->getKey(),
        'alias' => $alias,
        'normalized_alias' => app(MedicineNormalizer::class)->normalizeName($alias),
        'status' => AliasStatus::Approved,
        'source' => AliasSource::Admin,
    ]);
}

function enableTwoFactorForUser(User $user): User
{
    if ($user->hasEnabledTwoFactorAuthentication()) {
        return $user;
    }

    app(EnableTwoFactorAuthentication::class)($user);
    $user->refresh();

    $encryptedSecret = $user->two_factor_secret;

    if (! is_string($encryptedSecret)) {
        throw new RuntimeException('Failed to generate a two factor secret.');
    }

    $code = app(Google2FA::class)->getCurrentOtp(
        Fortify::currentEncrypter()->decrypt($encryptedSecret),
    );

    app(ConfirmTwoFactorAuthentication::class)($user, $code);

    Cache::flush();

    return $user->refresh();
}

function platformAdmin(?User $user = null, bool $withTwoFactor = true): User
{
    $user ??= User::factory()->create();

    app(GrantPlatformAdmin::class)->handle($user);

    return $withTwoFactor ? enableTwoFactorForUser($user) : $user->refresh();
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
 * @param  array<string, mixed>  $overrides
 */
function branchFor(Organization $organization, User $actor, array $overrides = []): Branch
{
    return app(CreateBranch::class)->handle(
        $organization,
        new CreateBranchData(
            name: (string) ($overrides['name'] ?? 'Main Branch'),
            addressLine1: (string) ($overrides['address_line_1'] ?? '123 Main Street'),
            cityMunicipality: (string) ($overrides['city_municipality'] ?? 'Cagayan de Oro'),
            province: (string) ($overrides['province'] ?? 'Misamis Oriental'),
            latitude: (float) ($overrides['latitude'] ?? 8.4542),
            longitude: (float) ($overrides['longitude'] ?? 124.6319),
            locationSource: $overrides['location_source'] ?? LocationSource::PinAdjusted,
            addressLine2: $overrides['address_line_2'] ?? null,
            barangay: $overrides['barangay'] ?? null,
            postalCode: $overrides['postal_code'] ?? '9000',
            country: (string) ($overrides['country'] ?? 'PH'),
            phone: $overrides['phone'] ?? '+639171234567',
            hours: (array) ($overrides['hours'] ?? []),
        ),
        $actor,
    );
}

/**
 * @param  array<string, mixed>  $overrides
 */
function inventoryItemFor(Branch $branch, User $actor, array $overrides = []): InventoryItem
{
    $organization = Organization::query()->findOrFail($branch->organization_id);

    return app(CreateInventoryItem::class)->handle(
        $organization,
        $branch,
        new CreateInventoryItemData(
            localName: (string) ($overrides['local_name'] ?? 'Test Item'),
            unit: (string) ($overrides['unit'] ?? 'tablet'),
            quantity: (int) ($overrides['quantity'] ?? 10),
            sku: $overrides['sku'] ?? null,
            price: isset($overrides['price']) ? (string) $overrides['price'] : null,
            lowStockThreshold: array_key_exists('low_stock_threshold', $overrides)
                ? $overrides['low_stock_threshold']
                : 5,
            availabilityMode: $overrides['availability_mode'] ?? AvailabilityMode::Quantity,
            manualStatus: $overrides['manual_status'] ?? null,
            medicineId: $overrides['medicine_id'] ?? null,
            productId: $overrides['product_id'] ?? null,
        ),
        $actor,
    );
}

function publishedListingFor(
    Branch $branch,
    User $actor,
    Medicine $medicine,
    int $quantity = 100,
    int $lowStockThreshold = 10,
    ?Carbon $lastConfirmedAt = null,
): PublicListing {
    $item = inventoryItemFor($branch, $actor, [
        'quantity' => $quantity,
        'low_stock_threshold' => $lowStockThreshold,
        'medicine_id' => $medicine->getKey(),
    ]);

    app(SetInventoryPublication::class)->handle($branch, [$item->getKey()], true, $actor);

    $listing = PublicListing::query()
        ->where('inventory_item_id', $item->getKey())
        ->firstOrFail();

    if ($lastConfirmedAt !== null) {
        InventoryItem::query()->whereKey($item->getKey())->update([
            'last_stock_confirmed_at' => $lastConfirmedAt,
        ]);
        $listing->update(['last_stock_confirmed_at' => $lastConfirmedAt]);
    }

    return $listing->refresh();
}

function inventoryImportFixture(string $filename): UploadedFile
{
    $path = __DIR__.'/Fixtures/Imports/'.$filename;

    return new UploadedFile(
        $path,
        $filename,
        null,
        null,
        true,
    );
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
