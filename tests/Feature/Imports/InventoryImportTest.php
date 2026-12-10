<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Medicine;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Models\InventoryImportRow;
use App\Domain\Imports\Models\SavedMatch;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Tenancy\Actions\AssignStaffToBranch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * @return array<string, Medicine>
 */
function cleanImportCatalog(): array
{
    return [
        'paracetamol' => medicineFor('Paracetamol', 'tablet', [
            ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
        ], false),
        'ibuprofen' => medicineFor('Ibuprofen', 'tablet', [
            ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
        ], false),
        'amoxicillin' => medicineFor('Amoxicillin', 'capsule', [
            ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ], true),
        'cetirizine' => medicineFor('Cetirizine', 'tablet', [
            ['name' => 'Cetirizine', 'value' => 10, 'unit' => 'mg'],
        ], false),
        'mefenamic' => medicineFor('Mefenamic Acid', 'tablet', [
            ['name' => 'Mefenamic Acid', 'value' => 500, 'unit' => 'mg'],
        ], false),
        'losartan' => medicineFor('Losartan', 'tablet', [
            ['name' => 'Losartan', 'value' => 50, 'unit' => 'mg'],
        ], false),
        'salbutamol' => medicineFor('Salbutamol', 'tablet', [
            ['name' => 'Salbutamol', 'value' => 2, 'unit' => 'mg'],
        ], false),
        'omeprazole' => medicineFor('Omeprazole', 'capsule', [
            ['name' => 'Omeprazole', 'value' => 20, 'unit' => 'mg'],
        ], false),
    ];
}

it('previews and loads a clean snapshot', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);
    cleanImportCatalog();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'previewed')
        ->assertJsonPath('data.header_row', 1)
        ->assertJsonPath('data.counts.create', 8)
        ->assertJsonPath('data.counts.reject', 0);

    $importId = $response->json('data.id');

    $this->actingAs($owner)
        ->postJson("{$base}/{$importId}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect(InventoryItem::query()->count())->toBe(8)
        ->and(StockMovement::query()->count())->toBe(7);

    $paracetamol = InventoryItem::query()->where('local_name', 'Paracetamol')->firstOrFail();

    expect($paracetamol->quantity)->toBe(120)
        ->and($paracetamol->price)->toBe('3.50')
        ->and($paracetamol->match_status)->toBe(MatchStatus::Confirmed)
        ->and($paracetamol->last_stock_confirmed_at)->not->toBeNull();

    $amoxicillin = InventoryItem::query()->where('local_name', 'Amoxicillin')->firstOrFail();

    expect($amoxicillin->quantity)->toBe(0);
});

it('rejects applying the same file twice unless forced', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);
    cleanImportCatalog();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $first = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($owner)
        ->postJson("{$base}/{$first->json('data.id')}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    $second = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $secondId = $second->json('data.id');

    $this->actingAs($owner)
        ->postJson("{$base}/{$secondId}/approve")
        ->assertStatus(422)
        ->assertJsonValidationErrors('file');

    $this->actingAs($owner)
        ->postJson("{$base}/{$secondId}/approve", ['force' => true])
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect(InventoryItem::query()->count())->toBe(8);
});

it('rejects invalid rows and skips duplicate rows', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    foreach ([
        ['Paracetamol', 'tablet', 500],
        ['Ibuprofen', 'tablet', 200],
        ['Cetirizine', 'tablet', 10],
        ['Losartan', 'tablet', 50],
    ] as [$name, $form, $strength]) {
        medicineFor($name, $form, [['name' => $name, 'value' => $strength, 'unit' => 'mg']], false);
    }

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('04-duplicates-invalid.csv'),
        'mode' => 'partial',
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'previewed')
        ->assertJsonPath('data.counts.create', 2)
        ->assertJsonPath('data.counts.skip', 1)
        ->assertJsonPath('data.counts.reject', 3)
        ->assertJsonPath('data.error_summary.invalid_quantity', 1)
        ->assertJsonPath('data.error_summary.missing_name', 1)
        ->assertJsonPath('data.error_summary.invalid_price', 1)
        ->assertJsonPath('data.error_summary.duplicate_row', 1);

    $this->actingAs($owner)
        ->postJson("{$base}/{$response->json('data.id')}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect(InventoryItem::query()->count())->toBe(2)
        ->and(InventoryItem::query()->where('local_name', 'Ibuprofen')->exists())->toBeFalse()
        ->and(InventoryItem::query()->where('quantity', '<', 0)->exists())->toBeFalse();
});

it('marks items missing from a snapshot without deleting them', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);
    cleanImportCatalog();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $first = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($owner)
        ->postJson("{$base}/{$first->json('data.id')}/approve")
        ->assertOk();

    $second = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('10-snapshot-missing.xlsx'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $second->assertJsonPath('data.status', 'previewed')
        ->assertJsonPath('data.counts.update', 2)
        ->assertJsonPath('data.counts.create', 0);

    $this->actingAs($owner)
        ->postJson("{$base}/{$second->json('data.id')}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect(InventoryItem::query()->count())->toBe(8);

    $paracetamol = InventoryItem::query()->where('local_name', 'Paracetamol')->firstOrFail();
    $missing = InventoryItem::query()->where('local_name', 'Ibuprofen')->firstOrFail();

    expect($paracetamol->quantity)->toBe(5)
        ->and($paracetamol->not_in_latest_snapshot_at)->toBeNull()
        ->and($missing->not_in_latest_snapshot_at)->not->toBeNull();
});

it('leaves absent items untouched in partial mode', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);
    cleanImportCatalog();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $first = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($owner)
        ->postJson("{$base}/{$first->json('data.id')}/approve")
        ->assertOk();

    $second = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('05-partial-updates.csv'),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $second->assertJsonPath('data.counts.create', 1)
        ->assertJsonPath('data.counts.update', 2);

    $this->actingAs($owner)
        ->postJson("{$base}/{$second->json('data.id')}/approve")
        ->assertOk();

    expect(InventoryItem::query()->count())->toBe(9)
        ->and(InventoryItem::query()->where('local_name', 'Paracetamol')->value('quantity'))->toBe(75)
        ->and(InventoryItem::query()->where('local_name', 'Ibuprofen')->value('quantity'))->toBe(15)
        ->and(InventoryItem::query()->where('local_name', 'Omeprazole')->value('not_in_latest_snapshot_at'))->toBeNull();
});

it('imports status-only availability', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    foreach ([
        ['Paracetamol', 'tablet', 500],
        ['Ibuprofen', 'tablet', 200],
        ['Cetirizine', 'tablet', 10],
        ['Losartan', 'tablet', 50],
    ] as [$name, $form, $strength]) {
        medicineFor($name, $form, [['name' => $name, 'value' => $strength, 'unit' => 'mg']], false);
    }

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('07-status-only.csv'),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $response->assertJsonPath('data.counts.create', 3)
        ->assertJsonPath('data.counts.reject', 1);

    $this->actingAs($owner)
        ->postJson("{$base}/{$response->json('data.id')}/approve")
        ->assertOk();

    $paracetamol = InventoryItem::query()->where('local_name', 'Paracetamol')->firstOrFail();
    $ibuprofen = InventoryItem::query()->where('local_name', 'Ibuprofen')->firstOrFail();

    expect($paracetamol->availability_mode->value)->toBe('status_only')
        ->and($paracetamol->manual_status->value)->toBe('in_stock')
        ->and($ibuprofen->manual_status->value)->toBe('low')
        ->and($paracetamol->last_stock_confirmed_at)->toBeNull();
});

it('reads xlsx fixtures', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    $paracetamol = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $ibuprofen = medicineFor('Ibuprofen', 'capsule', [
        ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
    ], false);

    productFor($paracetamol, 'Biogesic')->forceFill(['barcode' => '480000000001'])->save();
    productFor($ibuprofen, 'Medicol')->forceFill(['barcode' => '480000000002'])->save();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('09-branded-snapshot.xlsx'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $response->assertJsonPath('data.header_row', 3)
        ->assertJsonPath('data.counts.create', 4);

    $this->actingAs($owner)
        ->postJson("{$base}/{$response->json('data.id')}/approve")
        ->assertOk();

    expect(InventoryItem::query()->count())->toBe(4);
});

it('parses quantity suffixes and currency-formatted prices', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    foreach ([
        ['Paracetamol', 'tablet', 500],
        ['Ibuprofen', 'tablet', 200],
        ['Amoxicillin', 'capsule', 500],
        ['Cetirizine', 'tablet', 10],
        ['Mefenamic Acid', 'tablet', 500],
    ] as [$name, $form, $strength]) {
        medicineFor($name, $form, [['name' => $name, 'value' => $strength, 'unit' => 'mg']], false);
    }

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('03-quantity-units.csv'),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $response->assertJsonPath('data.counts.create', 4)
        ->assertJsonPath('data.counts.reject', 1)
        ->assertJsonPath('data.error_summary.invalid_quantity', 1);

    $this->actingAs($owner)
        ->postJson("{$base}/{$response->json('data.id')}/approve")
        ->assertOk();

    $amoxicillin = InventoryItem::query()->where('local_name', 'Amoxicillin 500 mg capsule')->firstOrFail();
    $paracetamol = InventoryItem::query()->where('local_name', 'Paracetamol 500 mg tablet')->firstOrFail();

    expect($amoxicillin->quantity)->toBe(3)
        ->and($amoxicillin->unit)->toBe('box')
        ->and($amoxicillin->price)->toBe('1250.00')
        ->and($paracetamol->price)->toBe('3.50');
});

it('ignores blank rows, BOM, and summary rows', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    medicineFor('Paracetamol', 'tablet', [['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg']], false);
    medicineFor('Ibuprofen', 'tablet', [['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg']], false);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('06-encoding-noise.csv'),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $response->assertJsonPath('data.counts.create', 2)
        ->assertJsonPath('data.counts.skip', 1)
        ->assertJsonPath('data.counts.reject', 0);

    $this->actingAs($owner)
        ->postJson("{$base}/{$response->json('data.id')}/approve")
        ->assertOk();

    expect(InventoryItem::query()->count())->toBe(2);
});

it('fails safely when no header row can be detected', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => UploadedFile::fake()->createWithContent('broken.csv', "foo,bar\n1,2\n"),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $response->assertJsonPath('data.status', 'failed');
    expect($response->json('data.failure_message'))->toContain('header row');

    $this->actingAs($owner)
        ->postJson("{$base}/{$response->json('data.id')}/approve")
        ->assertStatus(422);
});

it('applies a column mapping override and re-previews', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    $paracetamol = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $ibuprofen = medicineFor('Ibuprofen', 'capsule', [
        ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
    ], false);
    $amoxicillin = medicineFor('Amoxicillin', 'capsule', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
    ], true);
    $cetirizine = medicineFor('Cetirizine', 'tablet', [
        ['name' => 'Cetirizine', 'value' => 10, 'unit' => 'mg'],
    ], false);

    productFor($paracetamol, 'Biogesic');
    productFor($ibuprofen, 'Medicol');
    productFor($amoxicillin, 'Amoxil');
    productFor($cetirizine, 'Zyrtec');

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $upload = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('08-wide-snapshot.csv'),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($owner)
        ->patchJson("{$base}/{$upload->json('data.id')}/mapping", [
            'mapping' => ['quantity' => 5],
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'previewed')
        ->assertJsonPath('data.counts.create', 4);

    $this->actingAs($owner)
        ->postJson("{$base}/{$upload->json('data.id')}/approve")
        ->assertOk();

    expect(InventoryItem::query()->where('local_name', 'Biogesic 500mg Tablet')->value('quantity'))->toBe(100);
});

it('cancels a previewed import and blocks approval', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);
    cleanImportCatalog();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $upload = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $importId = $upload->json('data.id');

    $this->actingAs($owner)
        ->postJson("{$base}/{$importId}/cancel")
        ->assertNoContent();

    expect(InventoryImport::query()->findOrFail($importId)->status)->toBe(ImportStatus::Cancelled);

    $this->actingAs($owner)
        ->postJson("{$base}/{$importId}/approve")
        ->assertStatus(422)
        ->assertJsonValidationErrors('status');
});

it('enforces import permissions and tenant isolation', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Import Pharmacy A');
    $branchA = branchFor($organizationA, $ownerA);
    [$staffA] = tenantWithStaff($organizationA);
    app(AssignStaffToBranch::class)->handle($branchA, $organizationA, $staffA, $ownerA);
    cleanImportCatalog();

    $baseA = "/api/v1/tenant/organizations/{$organizationA->getKey()}/branches/{$branchA->getKey()}/imports";

    $this->actingAs($staffA)
        ->post($baseA, [
            'file' => inventoryImportFixture('01-clean-snapshot.csv'),
            'mode' => 'snapshot',
        ], ['Accept' => 'application/json'])
        ->assertForbidden();

    $upload = $this->actingAs($ownerA)->post($baseA, [
        'file' => inventoryImportFixture('01-clean-snapshot.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($staffA)->getJson($baseA)->assertOk();

    [$organizationB, $ownerB] = tenantWithOwner(null, 'Import Pharmacy B');
    $branchB = branchFor($organizationB, $ownerB);
    $baseB = "/api/v1/tenant/organizations/{$organizationB->getKey()}/branches/{$branchB->getKey()}/imports";

    $this->actingAs($ownerB)
        ->getJson("{$baseB}/{$upload->json('data.id')}")
        ->assertNotFound();
});

it('does not clear existing optional fields that are absent from the file', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    medicineFor('Paracetamol', 'tablet', [['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg']], false);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $firstCsv = "Medicine Name,Strength,Form,Quantity,Unit,Price,SKU,Low Stock Threshold\n"
        ."Paracetamol,500 mg,tablet,10,tablet,3.50,PAR-001,4\n";

    $first = $this->actingAs($owner)->post($base, [
        'file' => UploadedFile::fake()->createWithContent('first.csv', $firstCsv),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($owner)->postJson("{$base}/{$first->json('data.id')}/approve")->assertOk();

    $secondCsv = "Medicine Name,Quantity,Unit\nParacetamol,12,tablet\n";

    $second = $this->actingAs($owner)->post($base, [
        'file' => UploadedFile::fake()->createWithContent('second.csv', $secondCsv),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $this->actingAs($owner)->postJson("{$base}/{$second->json('data.id')}/approve")->assertOk();

    $item = InventoryItem::query()->where('local_name', 'Paracetamol')->firstOrFail();

    expect($item->quantity)->toBe(12)
        ->and($item->sku)->toBe('PAR-001')
        ->and($item->price)->toBe('3.50')
        ->and($item->low_stock_threshold)->toBe(4);
});

it('confirms an unmatched row and remembers the saved match', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    $paracetamol = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";
    $csv = "Medicine Name,Strength,Form,Quantity,Unit,Price\nBiogesic,500 mg,tablet,10,tablet,12.50\n";

    $upload = $this->actingAs($owner)->post($base, [
        'file' => UploadedFile::fake()->createWithContent('brand.csv', $csv),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $importId = $upload->json('data.id');
    $row = InventoryImportRow::query()->where('import_id', $importId)->where('row_number', 2)->firstOrFail();

    expect($row->match_status)->toBe(MatchStatus::Unmatched);

    $this->actingAs($owner)
        ->patchJson("{$base}/{$importId}/rows/{$row->getKey()}/match", [
            'medicine_id' => $paracetamol->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('data.match_status', 'confirmed')
        ->assertJsonPath('data.medicine.id', $paracetamol->getKey());

    expect(SavedMatch::query()->count())->toBe(1);

    $this->actingAs($owner)
        ->postJson("{$base}/{$importId}/approve")
        ->assertOk();

    expect(InventoryItem::query()->where('local_name', 'Biogesic')->value('medicine_id'))->toBe($paracetamol->getKey());

    $csv2 = "Medicine Name,Strength,Form,Quantity,Unit,Price\nBiogesic,500 mg,tablet,11,tablet,12.50\n";

    $second = $this->actingAs($owner)->post($base, [
        'file' => UploadedFile::fake()->createWithContent('brand-2.csv', $csv2),
        'mode' => 'partial',
    ], ['Accept' => 'application/json'])->assertCreated();

    $secondRow = InventoryImportRow::query()
        ->where('import_id', $second->json('data.id'))
        ->where('row_number', 2)
        ->firstOrFail();

    expect($secondRow->match_status)->toBe(MatchStatus::Confirmed)
        ->and($secondRow->matched_medicine_id)->toBe($paracetamol->getKey());
});

it('stores and deletes import templates', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/import-templates";

    $response = $this->actingAs($owner)
        ->postJson($base, [
            'name' => 'Supplier A layout',
            'mapping' => ['local_name' => 0, 'quantity' => 1],
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Supplier A layout');

    $this->actingAs($owner)
        ->postJson($base, [
            'name' => 'Supplier A layout',
            'mapping' => ['local_name' => 0],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');

    $this->actingAs($owner)
        ->getJson($base)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $templateId = $response->json('data.id');

    $this->actingAs($owner)
        ->deleteJson("{$base}/{$templateId}")
        ->assertNoContent();

    $this->actingAs($owner)->getJson($base)->assertOk()->assertJsonCount(0, 'data');
});

it('detects messy headers and matches branded products by barcode', function (): void {
    [$organization, $owner] = tenantWithOwner(null, 'Import Pharmacy');
    $branch = branchFor($organization, $owner);

    $paracetamol = medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);
    $ibuprofen = medicineFor('Ibuprofen', 'capsule', [
        ['name' => 'Ibuprofen', 'value' => 200, 'unit' => 'mg'],
    ], false);

    productFor($paracetamol, 'Biogesic')->forceFill(['barcode' => '480000000001'])->save();
    productFor($ibuprofen, 'Medicol')->forceFill(['barcode' => '480000000002'])->save();

    $base = "/api/v1/tenant/organizations/{$organization->getKey()}/branches/{$branch->getKey()}/imports";

    $response = $this->actingAs($owner)->post($base, [
        'file' => inventoryImportFixture('02-messy-headers.csv'),
        'mode' => 'snapshot',
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'previewed')
        ->assertJsonPath('data.header_row', 4)
        ->assertJsonPath('data.counts.create', 4);

    $import = InventoryImport::query()->findOrFail($response->json('data.id'));
    $branded = InventoryImportRow::query()
        ->where('import_id', $import->getKey())
        ->where('row_number', 5)
        ->firstOrFail();

    expect($branded->matched_medicine_id)->toBe($paracetamol->getKey())
        ->and($branded->matched_product_id)->not->toBeNull();

    $this->actingAs($owner)
        ->postJson("{$base}/{$import->getKey()}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    $unknown = InventoryItem::query()->where('local_name', 'Unknown Herbal Mix 250mg')->firstOrFail();

    expect($unknown->match_status)->toBe(MatchStatus::Unmatched)
        ->and($unknown->medicine_id)->toBeNull()
        ->and($unknown->is_published)->toBeFalse();
});
