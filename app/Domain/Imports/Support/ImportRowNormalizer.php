<?php

declare(strict_types=1);

namespace App\Domain\Imports\Support;

use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Imports\DTOs\NormalizedImportRowData;
use App\Domain\Imports\Enums\ImportErrorCode;
use App\Domain\Imports\Exceptions\ImportParseException;
use App\Domain\Inventory\Enums\Availability;
use App\Domain\Inventory\Enums\AvailabilityMode;

final class ImportRowNormalizer
{
    private const array SUMMARY_LABELS = [
        'total', 'grand total', 'subtotal', 'summary', 'end', 'end of report',
    ];

    public function __construct(private readonly MedicineNormalizer $normalizer) {}

    /**
     * @param  array<int, string>  $row
     */
    public function isBlank(array $row): bool
    {
        foreach ($row as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $row
     */
    public function isSummaryRow(array $row): bool
    {
        foreach ($row as $value) {
            $normalized = trim(mb_strtolower($value));

            if ($normalized !== '' && in_array($normalized, self::SUMMARY_LABELS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $mapping
     */
    public function normalize(array $row, array $mapping): NormalizedImportRowData
    {
        $value = fn (string $field): ?string => isset($mapping[$field])
            ? trim($row[$mapping[$field]] ?? '')
            : null;

        $localName = (string) ($value('local_name') ?? '');

        if ($localName === '') {
            throw new ImportParseException(ImportErrorCode::MissingName, 'Medicine name is required.');
        }

        $localName = mb_substr($localName, 0, 200);
        [$matchName, $parsedStrength, $parsedForm] = $this->splitName($localName);

        $strength = $this->normalizeStrength($value('strength'), $parsedStrength);
        $form = $value('dosage_form') !== null && $value('dosage_form') !== ''
            ? $this->normalizer->normalizeDosageForm((string) $value('dosage_form'))
            : $parsedForm;

        [$quantity, $quantityUnit] = $this->parseQuantity($value('quantity'));
        $availability = $this->parseAvailability($value('availability'));

        if ($quantity === null && $availability === null) {
            throw new ImportParseException(
                ImportErrorCode::InvalidQuantity,
                'Quantity is required when no availability status is supplied.',
            );
        }

        $unit = $this->cleanUnit($value('unit'));
        if ($unit === null) {
            $unit = $quantityUnit ?? 'unit';
        }

        $price = $this->parsePrice($value('price'));
        $sku = $this->nullableString($value('sku'), 64);
        $barcode = $this->nullableString($value('barcode'), 64);
        $threshold = $this->parseThreshold($value('low_stock_threshold'));

        $availabilityMode = $quantity !== null
            ? AvailabilityMode::Quantity
            : AvailabilityMode::StatusOnly;

        return new NormalizedImportRowData(
            localName: $localName,
            matchName: $this->normalizer->normalizeName($matchName) !== '' ? $matchName : $localName,
            strength: $strength,
            dosageForm: $form,
            quantity: $quantity,
            unit: $unit,
            price: $price,
            sku: $sku,
            barcode: $barcode,
            lowStockThreshold: $threshold,
            availabilityMode: $availabilityMode,
            manualStatus: $availabilityMode === AvailabilityMode::StatusOnly ? $availability : null,
            mappedFields: array_keys($mapping),
        );
    }

    /**
     * @return array{0: string, 1: string|null, 2: string|null}
     */
    private function splitName(string $localName): array
    {
        $matchName = $localName;
        $strength = null;
        $form = null;

        if (preg_match('/([0-9]+(?:[.,][0-9]+)?)\s*(mg|mcg|g|ml|l|%|iu)\b/iu', $localName, $matches) === 1) {
            $strength = $this->normalizer->normalizeStrength(
                str_replace(',', '.', $matches[1]),
                $matches[2],
            );
            $matchName = trim(str_replace($matches[0], ' ', $matchName));
        }

        $tokens = preg_split('/\s+/u', trim($matchName)) ?: [];
        $last = $tokens === [] ? null : $tokens[array_key_last($tokens)];

        if ($last !== null) {
            $normalizedForm = $this->normalizer->normalizeDosageForm($last);

            if (in_array($normalizedForm, $this->knownForms(), true)) {
                $form = $normalizedForm;
                array_pop($tokens);
                $matchName = implode(' ', $tokens);
            }
        }

        $matchName = trim(preg_replace('/\s+/u', ' ', $matchName) ?? $matchName, " \t\n\r\0\x0B-");

        return [$matchName === '' ? $localName : $matchName, $strength, $form];
    }

    /**
     * @return array{0: int|null, 1: string|null}
     */
    private function parseQuantity(?string $value): array
    {
        if ($value === null || $value === '') {
            return [null, null];
        }

        if (preg_match('/^\s*([0-9]+(?:[.,][0-9]+)?)\s*(.*)$/u', $value, $matches) !== 1) {
            throw new ImportParseException(ImportErrorCode::InvalidQuantity, 'Quantity must be a non-negative number.');
        }

        $numberRaw = preg_match('/^\d{1,3}(,\d{3})+$/', $matches[1]) === 1
            ? str_replace(',', '', $matches[1])
            : str_replace(',', '.', $matches[1]);
        $number = (int) round((float) $numberRaw);

        if ($number < 0) {
            throw new ImportParseException(ImportErrorCode::InvalidQuantity, 'Quantity cannot be negative.');
        }

        $suffix = trim($matches[2]);

        return [$number, $suffix !== '' ? $this->cleanUnit($suffix) : null];
    }

    private function parseAvailability(?string $value): ?Availability
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = preg_replace('/[^a-z]/', '', mb_strtolower($value)) ?? '';

        return match ($normalized) {
            'instock', 'available', 'yes', 'ok' => Availability::InStock,
            'low', 'lowstock', 'runninglow' => Availability::Low,
            'outofstock', 'unavailable', 'no', 'zero', 'soldout' => Availability::OutOfStock,
            default => throw new ImportParseException(
                ImportErrorCode::InvalidAvailability,
                'Availability must be In stock, Low, or Out of stock.',
            ),
        };
    }

    private function parsePrice(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $clean = preg_replace('/[^\d.,-]/u', '', str_replace(['₱', 'PHP', 'Php'], '', $value)) ?? '';
        $negative = str_starts_with($clean, '-');
        $clean = ltrim($clean, '-');

        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $clean) === 1) {
            $clean = str_replace(',', '', $clean);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $clean) === 1) {
            $clean = str_replace(',', '.', $clean);
        } elseif (preg_match('/^\d+(\.\d{1,2})?$/', $clean) !== 1) {
            throw new ImportParseException(ImportErrorCode::InvalidPrice, 'Price must be a valid amount.');
        }

        if ($negative) {
            throw new ImportParseException(ImportErrorCode::InvalidPrice, 'Price cannot be negative.');
        }

        return number_format((float) $clean, 2, '.', '');
    }

    private function parseThreshold(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $clean = preg_replace('/[^\d]/u', '', $value) ?? '';

        return $clean === '' ? null : (int) $clean;
    }

    private function normalizeStrength(?string $strength, ?string $parsed): ?string
    {
        $value = $strength !== null && trim($strength) !== '' ? $strength : $parsed;

        if ($value === null || trim($value) === '') {
            return null;
        }

        return $this->normalizer->normalizeStrengthExpression($value);
    }

    private function cleanUnit(?string $unit): ?string
    {
        if ($unit === null || trim($unit) === '') {
            return null;
        }

        $unit = mb_strtolower(trim($unit));
        $unit = preg_replace('/[^a-z ]/u', '', $unit) ?? $unit;

        return match ($unit) {
            'tab', 'tabs', 'tablet', 'tablets' => 'tablet',
            'cap', 'caps', 'capsule', 'capsules' => 'capsule',
            'box', 'boxes' => 'box',
            'bottle', 'bottles' => 'bottle',
            'pc', 'pcs', 'piece', 'pieces' => 'piece',
            'sachet', 'sachets' => 'sachet',
            'tube', 'tubes' => 'tube',
            '' => null,
            default => mb_substr($unit, 0, 32),
        };
    }

    private function nullableString(?string $value, int $max): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return mb_substr(trim($value), 0, $max);
    }

    /**
     * @return array<int, string>
     */
    private function knownForms(): array
    {
        return [
            'tablet', 'capsule', 'syrup', 'suspension', 'solution', 'injection', 'suppository',
            'ointment', 'cream', 'drops', 'sachet', 'ampule', 'vial', 'nebule', 'inhaler',
            'spray', 'lotion', 'gel', 'patch', 'lozenge', 'powder', 'granules', 'mouthwash',
            'shampoo', 'elixir', 'emulsion', 'foam', 'aerosol', 'vaginal tablet',
        ];
    }
}
