<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Support;

use InvalidArgumentException;

final class MedicineNormalizer
{
    /**
     * @var array<string, string>
     */
    private const array DOSAGE_FORM_SYNONYMS = [
        'tab' => 'tablet',
        'tabs' => 'tablet',
        'tablet' => 'tablet',
        'tablets' => 'tablet',
        'cap' => 'capsule',
        'caps' => 'capsule',
        'capsule' => 'capsule',
        'capsules' => 'capsule',
        'syr' => 'syrup',
        'syrup' => 'syrup',
        'syrups' => 'syrup',
        'susp' => 'suspension',
        'suspension' => 'suspension',
        'suspensions' => 'suspension',
        'sol' => 'solution',
        'solution' => 'solution',
        'solutions' => 'solution',
        'inj' => 'injection',
        'injection' => 'injection',
        'injections' => 'injection',
        'supp' => 'suppository',
        'suppository' => 'suppository',
        'suppositories' => 'suppository',
        'oint' => 'ointment',
        'ointment' => 'ointment',
        'ointments' => 'ointment',
        'cr' => 'cream',
        'cream' => 'cream',
        'creams' => 'cream',
        'gtt' => 'drops',
        'drop' => 'drops',
        'drops' => 'drops',
        'sachet' => 'sachet',
        'sachets' => 'sachet',
        'amp' => 'ampule',
        'ampule' => 'ampule',
        'ampoule' => 'ampule',
        'ampules' => 'ampule',
        'ampoules' => 'ampule',
        'vial' => 'vial',
        'vials' => 'vial',
        'neb' => 'nebule',
        'nebule' => 'nebule',
        'inhaler' => 'inhaler',
        'inhalers' => 'inhaler',
        'spray' => 'spray',
        'sprays' => 'spray',
        'lotion' => 'lotion',
        'lotions' => 'lotion',
        'gel' => 'gel',
        'gels' => 'gel',
        'patch' => 'patch',
        'patches' => 'patch',
        'lozenge' => 'lozenge',
        'lozenges' => 'lozenge',
        'troche' => 'lozenge',
        'troches' => 'lozenge',
        'powder' => 'powder',
        'powders' => 'powder',
        'granule' => 'granules',
        'granules' => 'granules',
        'mouthwash' => 'mouthwash',
        'shampoo' => 'shampoo',
        'elixir' => 'elixir',
        'emulsion' => 'emulsion',
        'foam' => 'foam',
        'aerosol' => 'aerosol',
        'vaginal tablet' => 'vaginal tablet',
        'vaginal tablets' => 'vaginal tablet',
    ];

    /**
     * @var array<string, string>
     */
    private const array UNIT_SYNONYMS = [
        'mg' => 'mg',
        'mgs' => 'mg',
        'milligram' => 'mg',
        'milligrams' => 'mg',
        'mcg' => 'mcg',
        'ug' => 'mcg',
        'microgram' => 'mcg',
        'micrograms' => 'mcg',
        'microg' => 'mcg',
        'g' => 'g',
        'gm' => 'g',
        'gms' => 'g',
        'gram' => 'g',
        'grams' => 'g',
        'kg' => 'kg',
        'kilogram' => 'kg',
        'kilograms' => 'kg',
        'ml' => 'ml',
        'mls' => 'ml',
        'milliliter' => 'ml',
        'milliliters' => 'ml',
        'millilitre' => 'ml',
        'millilitres' => 'ml',
        'l' => 'l',
        'liter' => 'l',
        'liters' => 'l',
        'litre' => 'l',
        'litres' => 'l',
        'iu' => 'iu',
        'unit' => 'iu',
        'units' => 'iu',
        '%' => 'percent',
        'percent' => 'percent',
        'pct' => 'percent',
        'dose' => 'dose',
        'doses' => 'dose',
        'm2' => 'm2',
    ];

    public function normalizeText(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(['–', '—', '−', '_'], '-', $value);
        $value = str_replace('&', '+', $value);
        $value = preg_replace('/\band\b/u', '+', $value) ?? $value;
        $value = preg_replace('/[^\p{L}\p{N}+%]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s*\+\s*/u', ' + ', $value) ?? $value;

        return trim($value, " \t\n\r\0\x0B+");
    }

    public function normalizeName(string $value): string
    {
        return $this->normalizeText($value);
    }

    public function normalizeDosageForm(string $value): string
    {
        $form = $this->normalizeText($value);

        return self::DOSAGE_FORM_SYNONYMS[$form] ?? $form;
    }

    public function normalizeUnit(string $unit): string
    {
        $unit = mb_strtolower(trim($unit), 'UTF-8');
        $unit = str_replace(['µ', 'μ'], 'u', $unit);
        $unit = preg_replace('/\s+per\s+/u', '/', $unit) ?? $unit;
        $unit = preg_replace('/\s+/u', '', $unit) ?? $unit;

        if (isset(self::UNIT_SYNONYMS[$unit])) {
            return self::UNIT_SYNONYMS[$unit];
        }

        if (str_contains($unit, '/')) {
            $parts = explode('/', $unit);

            return implode('/', array_map(fn (string $part): string => $this->normalizeUnit($part), $parts));
        }

        if (preg_match('/^([0-9.]+)([a-z]+)$/', $unit, $matches) === 1) {
            return $matches[1].$this->normalizeUnit($matches[2]);
        }

        return $unit;
    }

    public function normalizeStrength(float|int|string $value, string $unit): string
    {
        $number = (float) $value;
        $unit = $this->normalizeUnit($unit);

        $milligrams = match ($unit) {
            'mg' => $number,
            'g' => $number * 1000,
            'mcg' => $number / 1000,
            default => null,
        };

        if ($milligrams !== null) {
            return $this->formatNumber($milligrams).'mg';
        }

        $milliliters = match ($unit) {
            'ml' => $number,
            'l' => $number * 1000,
            default => null,
        };

        if ($milliliters !== null) {
            return $this->formatNumber($milliliters).'ml';
        }

        if ($unit === 'percent') {
            return $this->formatNumber($number).'%';
        }

        return $this->formatNumber($number).$unit;
    }

    public function normalizeStrengthExpression(string $value): string
    {
        $parts = preg_split('/\s*\+\s*/', trim($value)) ?: [$value];
        $normalized = [];

        foreach ($parts as $part) {
            if (preg_match('/^([0-9.]+)\s*([a-zA-Zµ%\/].*)$/u', $part, $matches) === 1) {
                $normalized[] = $this->normalizeStrength((float) $matches[1], $matches[2]);

                continue;
            }

            $normalized[] = $this->normalizeText($part);
        }

        sort($normalized);

        return implode('+', $normalized);
    }

    public function formatStrength(float|int|string $value, string $unit): string
    {
        $normalizedUnit = $this->normalizeUnit($unit);

        if ($normalizedUnit === 'percent') {
            return $this->formatNumber((float) $value).'%';
        }

        return $this->formatNumber((float) $value).' '.$normalizedUnit;
    }

    /**
     * @param  array<int, array{name: string, value: float|int|string, unit: string}>  $ingredients
     */
    public function fingerprint(string $dosageForm, array $ingredients): string
    {
        if ($ingredients === []) {
            throw new InvalidArgumentException('A medicine fingerprint requires at least one ingredient.');
        }

        $parts = [];

        foreach ($ingredients as $ingredient) {
            $parts[] = $this->normalizeName($ingredient['name']).'|'.$this->normalizeStrength($ingredient['value'], $ingredient['unit']);
        }

        sort($parts);

        return hash('sha256', $this->normalizeDosageForm($dosageForm).'|'.implode(';', $parts));
    }

    private function formatNumber(float $value): string
    {
        $formatted = number_format($value, 4, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
