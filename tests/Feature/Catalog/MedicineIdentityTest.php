<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Medicine;

it('merges the same medicine across spelling, unit, and form variants', function (): void {
    medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ], false);

    medicineFor(' paracetamol ', 'Tab', [
        ['name' => ' PARACETAMOL ', 'value' => 0.5, 'unit' => 'g'],
    ], false);

    expect(Medicine::query()->count())->toBe(1);

    $medicine = Medicine::query()->firstOrFail();

    expect($medicine->normalized_name)->toBe('paracetamol')
        ->and($medicine->dosage_form)->toBe('tablet')
        ->and($medicine->ingredients()->count())->toBe(1)
        ->and($medicine->ingredients()->firstOrFail()->normalized_name)->toBe('paracetamol')
        ->and($medicine->ingredients()->firstOrFail()->strength_unit)->toBe('g');
});

it('never merges medicines that differ in strength', function (): void {
    medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 250, 'unit' => 'mg'],
    ]);

    expect(Medicine::query()->count())->toBe(2);
});

it('never merges medicines that differ in dosage form', function (): void {
    medicineFor('Paracetamol', 'tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    medicineFor('Paracetamol', 'capsule', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    expect(Medicine::query()->count())->toBe(2);
});

it('merges combination medicines regardless of ingredient order', function (): void {
    medicineFor('Amoxicillin + Clavulanic Acid', 'tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
    ]);

    medicineFor('Clavulanic Acid + Amoxicillin', 'tablet', [
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
    ]);

    expect(Medicine::query()->count())->toBe(1);
});

it('does not merge combination medicines with different ingredient strengths', function (): void {
    medicineFor('Amoxicillin + Clavulanic Acid', 'tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
    ]);

    medicineFor('Amoxicillin + Clavulanic Acid', 'tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 62.5, 'unit' => 'mg'],
    ]);

    expect(Medicine::query()->count())->toBe(2);
});
