<?php

declare(strict_types=1);

use App\Domain\Catalog\Enums\SuggestionStatus;
use App\Domain\Catalog\Models\CatalogSuggestion;
use App\Domain\Imports\Enums\ImportMode;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Models\ImportTemplate;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Tenancy\Actions\AssignStaffToBranch;
use App\Domain\Tenancy\Models\Invitation;

it('denies cross-tenant access across every tenant resource family', function (): void {
    [$organizationA, $ownerA] = tenantWithOwner(null, 'Alpha Pharmacy');
    $branchA = branchFor($organizationA, $ownerA, ['name' => 'Alpha Main']);
    inventoryItemFor($branchA, $ownerA);

    [$organizationB, $ownerB] = tenantWithOwner(null, 'Beta Pharmacy');
    $branchB = branchFor($organizationB, $ownerB, ['name' => 'Beta Main']);
    $itemB = inventoryItemFor($branchB, $ownerB, ['local_name' => 'Beta Item']);

    [$staffB, $membershipB] = tenantWithStaff($organizationB);
    app(AssignStaffToBranch::class)->handle($branchB, $organizationB, $staffB, $ownerB);
    $assignmentB = $branchB->assignments()->firstOrFail();

    $importB = InventoryImport::query()->create([
        'organization_id' => $organizationB->getKey(),
        'branch_id' => $branchB->getKey(),
        'uploaded_by' => $ownerB->getKey(),
        'mode' => ImportMode::Partial,
        'status' => ImportStatus::Previewed,
        'file_hash' => str_repeat('b', 64),
        'file_path' => 'imports/beta.csv',
        'original_filename' => 'beta.csv',
        'mime_type' => 'text/csv',
        'size_bytes' => 10,
    ]);

    $templateB = ImportTemplate::query()->create([
        'organization_id' => $organizationB->getKey(),
        'branch_id' => $branchB->getKey(),
        'name' => 'Beta template',
        'column_mapping' => ['local_name' => 0, 'quantity' => 1],
        'created_by' => $ownerB->getKey(),
    ]);

    $invitationB = Invitation::query()->create([
        'organization_id' => $organizationB->getKey(),
        'email' => 'beta-staff@example.com',
        'role' => 'staff',
        'branch_ids' => [$branchB->getKey()],
        'token_hash' => hash('sha256', 'beta-invitation'),
        'expires_at' => now()->addDay(),
        'invited_by' => $ownerB->getKey(),
    ]);

    $suggestionB = CatalogSuggestion::query()->create([
        'organization_id' => $organizationB->getKey(),
        'submitted_by' => $ownerB->getKey(),
        'proposed_data' => ['proposed_name' => 'Beta Medicine', 'strength' => '5 mg', 'dosage_form' => 'tablet'],
        'status' => SuggestionStatus::Pending,
    ]);

    $baseA = "/api/v1/tenant/organizations/{$organizationA->getKey()}";
    $branchBaseA = "{$baseA}/branches/{$branchA->getKey()}";

    $this->actingAs($ownerA)->getJson("/api/v1/tenant/organizations/{$organizationB->getKey()}")->assertNotFound();
    $this->actingAs($ownerA)->patchJson("/api/v1/tenant/organizations/{$organizationB->getKey()}", ['name' => 'Hijacked'])->assertNotFound();

    $this->actingAs($ownerA)->getJson("{$baseA}/branches/{$branchB->getKey()}")->assertNotFound();
    $this->actingAs($ownerA)->patchJson("{$baseA}/branches/{$branchB->getKey()}", ['name' => 'Hijacked'])->assertNotFound();

    $this->actingAs($ownerA)
        ->deleteJson("{$branchBaseA}/assignments/{$assignmentB->getKey()}")
        ->assertNotFound();

    $this->actingAs($ownerA)->getJson("{$branchBaseA}/imports/{$importB->getKey()}")->assertNotFound();
    $this->actingAs($ownerA)->getJson("{$branchBaseA}/imports/{$importB->getKey()}/rows")->assertNotFound();
    $this->actingAs($ownerA)->postJson("{$branchBaseA}/imports/{$importB->getKey()}/approve")->assertNotFound();
    $this->actingAs($ownerA)->postJson("{$branchBaseA}/imports/{$importB->getKey()}/cancel")->assertNotFound();
    $this->actingAs($ownerA)
        ->patchJson("{$branchBaseA}/imports/{$importB->getKey()}/mapping", ['mapping' => ['quantity' => 1]])
        ->assertNotFound();

    $this->actingAs($ownerA)
        ->deleteJson("{$branchBaseA}/import-templates/{$templateB->getKey()}")
        ->assertNotFound();

    $this->actingAs($ownerA)->getJson("{$branchBaseA}/inventory/{$itemB->getKey()}")->assertNotFound();
    $this->actingAs($ownerA)->patchJson("{$branchBaseA}/inventory/{$itemB->getKey()}", ['price' => 1])->assertNotFound();
    $this->actingAs($ownerA)->deleteJson("{$branchBaseA}/inventory/{$itemB->getKey()}")->assertNotFound();
    $this->actingAs($ownerA)
        ->postJson("{$branchBaseA}/inventory/{$itemB->getKey()}/adjustments", ['type' => 'receipt', 'quantity_delta' => 1])
        ->assertNotFound();
    $this->actingAs($ownerA)
        ->postJson("{$branchBaseA}/inventory/{$itemB->getKey()}/confirm-stock")
        ->assertNotFound();
    $this->actingAs($ownerA)->getJson("{$branchBaseA}/inventory/{$itemB->getKey()}/movements")->assertNotFound();
    $this->actingAs($ownerA)->getJson("{$branchBaseA}/inventory/{$itemB->getKey()}/match-candidates")->assertNotFound();
    $this->actingAs($ownerA)
        ->putJson("{$branchBaseA}/inventory/{$itemB->getKey()}/match", ['medicine_id' => null])
        ->assertNotFound();

    $invitations = $this->actingAs($ownerA)->getJson("{$baseA}/invitations")->assertOk();
    expect(json_encode($invitations->json()))->not->toContain($invitationB->getKey());

    $this->actingAs($ownerA)
        ->deleteJson("{$baseA}/invitations/{$invitationB->getKey()}")
        ->assertNotFound();

    $this->actingAs($ownerA)
        ->patchJson("{$baseA}/members/{$membershipB->getKey()}", ['role' => 'staff'])
        ->assertNotFound();
    $this->actingAs($ownerA)
        ->deleteJson("{$baseA}/members/{$membershipB->getKey()}")
        ->assertNotFound();

    $suggestions = $this->actingAs($ownerA)->getJson("{$baseA}/catalog/suggestions")->assertOk();
    expect(json_encode($suggestions->json()))->not->toContain($suggestionB->getKey());

    $this->actingAs($ownerA)
        ->getJson("{$baseA}/reports/summary")
        ->assertOk()
        ->assertJsonPath('data.items', 1)
        ->assertJsonPath('data.branches', 1);

    $audit = $this->actingAs($ownerA)->getJson("{$baseA}/audit-logs")->assertOk();
    expect(json_encode($audit->json()))->not->toContain($suggestionB->getKey());

    expect($itemB->refresh()->local_name)->toBe('Beta Item')
        ->and($invitationB->refresh()->revoked_at)->toBeNull()
        ->and($importB->refresh()->status)->toBe(ImportStatus::Previewed);
});
