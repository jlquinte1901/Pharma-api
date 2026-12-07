<?php

declare(strict_types=1);

use App\Domain\Catalog\Support\MedicineNormalizer;

beforeEach(function (): void {
    $this->normalizer = new MedicineNormalizer;
});

it('normalizes casing, whitespace, punctuation, and combination separators', function (): void {
    expect($this->normalizer->normalizeName('  PARACETAMOL  '))->toBe('paracetamol')
        ->and($this->normalizer->normalizeName('Paracetamol, 500 mg'))->toBe('paracetamol 500 mg')
        ->and($this->normalizer->normalizeName('Amoxicillin & Clavulanic Acid'))->toBe('amoxicillin + clavulanic acid')
        ->and($this->normalizer->normalizeName('Amoxicillin and Clavulanic Acid'))->toBe('amoxicillin + clavulanic acid')
        ->and($this->normalizer->normalizeName('Amoxicillin+Clavulanic Acid'))->toBe('amoxicillin + clavulanic acid')
        ->and($this->normalizer->normalizeName('  + Paracetamol +  '))->toBe('paracetamol')
        ->and($this->normalizer->normalizeName('Paracetamol—500mg'))->toBe('paracetamol 500mg');
});

it('normalizes dosage form synonyms', function (string $input, string $expected): void {
    expect($this->normalizer->normalizeDosageForm($input))->toBe($expected);
})->with([
    ['Tab', 'tablet'],
    ['TABS', 'tablet'],
    ['tablets', 'tablet'],
    ['Cap', 'capsule'],
    ['CAPS', 'capsule'],
    ['capsules', 'capsule'],
    ['Syr', 'syrup'],
    ['Susp', 'suspension'],
    ['Sol', 'solution'],
    ['Inj', 'injection'],
    ['Supp', 'suppository'],
    ['Oint', 'ointment'],
    ['Cr', 'cream'],
    ['Gtt', 'drops'],
    ['Ampoule', 'ampule'],
    ['Vaginal Tablets', 'vaginal tablet'],
    ['Granule', 'granules'],
]);

it('normalizes unit synonyms and compound units', function (string $input, string $expected): void {
    expect($this->normalizer->normalizeUnit($input))->toBe($expected);
})->with([
    ['MG', 'mg'],
    ['Milligrams', 'mg'],
    ['mcg', 'mcg'],
    ['µg', 'mcg'],
    ['ug', 'mcg'],
    ['G', 'g'],
    ['grams', 'g'],
    ['mL', 'ml'],
    ['Millilitres', 'ml'],
    ['L', 'l'],
    ['IU', 'iu'],
    ['units', 'iu'],
    ['%', 'percent'],
    ['percent', 'percent'],
    ['mg/5 mL', 'mg/5ml'],
    ['mcg per dose', 'mcg/dose'],
    ['IU/mL', 'iu/ml'],
]);

it('normalizes strengths to comparable identities', function (): void {
    expect($this->normalizer->normalizeStrength(500, 'mg'))->toBe('500mg')
        ->and($this->normalizer->normalizeStrength(0.5, 'g'))->toBe('500mg')
        ->and($this->normalizer->normalizeStrength(1000, 'mcg'))->toBe('1mg')
        ->and($this->normalizer->normalizeStrength(5, 'ml'))->toBe('5ml')
        ->and($this->normalizer->normalizeStrength(0.005, 'l'))->toBe('5ml')
        ->and($this->normalizer->normalizeStrength(100000, 'IU'))->toBe('100000iu')
        ->and($this->normalizer->normalizeStrength(0.1, '%'))->toBe('0.1%')
        ->and($this->normalizer->normalizeStrength(120, 'mg/5ml'))->toBe('120mg/5ml');
});

it('formats strengths for display', function (): void {
    expect($this->normalizer->formatStrength(500, 'mg'))->toBe('500 mg')
        ->and($this->normalizer->formatStrength(0.5, 'g'))->toBe('0.5 g')
        ->and($this->normalizer->formatStrength(0.1, '%'))->toBe('0.1%')
        ->and($this->normalizer->formatStrength(100000, 'iu'))->toBe('100000 iu')
        ->and($this->normalizer->formatStrength(120, 'mg/5ml'))->toBe('120 mg/5ml');
});

it('creates one fingerprint for the same medicine under different spellings', function (): void {
    $first = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    $second = $this->normalizer->fingerprint('Tab', [
        ['name' => ' paracetamol ', 'value' => 0.5, 'unit' => 'g'],
    ]);

    expect($first)->toBe($second);
});

it('never merges medicines that differ in strength', function (): void {
    $fiveHundred = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    $twoFifty = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Paracetamol', 'value' => 250, 'unit' => 'mg'],
    ]);

    expect($fiveHundred)->not->toBe($twoFifty);
});

it('never merges medicines that differ in dosage form', function (): void {
    $tablet = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    $capsule = $this->normalizer->fingerprint('capsule', [
        ['name' => 'Paracetamol', 'value' => 500, 'unit' => 'mg'],
    ]);

    expect($tablet)->not->toBe($capsule);
});

it('never merges combination medicines with different ingredient sets', function (): void {
    $amoxicillinClavulanate = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
    ]);

    $amoxicillinOnly = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
    ]);

    expect($amoxicillinClavulanate)->not->toBe($amoxicillinOnly);
});

it('sorts combination ingredients so order does not change identity', function (): void {
    $first = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
    ]);

    $second = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
    ]);

    expect($first)->toBe($second);
});

it('changes a combination fingerprint when one ingredient strength changes', function (): void {
    $first = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 125, 'unit' => 'mg'],
    ]);

    $second = $this->normalizer->fingerprint('tablet', [
        ['name' => 'Amoxicillin', 'value' => 500, 'unit' => 'mg'],
        ['name' => 'Clavulanic Acid', 'value' => 62.5, 'unit' => 'mg'],
    ]);

    expect($first)->not->toBe($second);
});

it('rejects fingerprints without ingredients', function (): void {
    $this->normalizer->fingerprint('tablet', []);
})->throws(InvalidArgumentException::class);
