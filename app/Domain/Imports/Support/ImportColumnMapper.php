<?php

declare(strict_types=1);

namespace App\Domain\Imports\Support;

use App\Domain\Imports\DTOs\DetectedColumnsData;
use App\Domain\Imports\Enums\ImportErrorCode;
use App\Domain\Imports\Exceptions\ImportParseException;

final class ImportColumnMapper
{
    /**
     * Aliases are ordered by preference. The first matching header wins.
     *
     * @var array<string, array<int, string>>
     */
    private const array ALIASES = [
        'local_name' => [
            'item description', 'product name', 'medicine name', 'drug name', 'item name',
            'description', 'generic name', 'generic', 'name', 'product',
        ],
        'quantity' => [
            'on hand', 'available qty', 'available quantity', 'stock qty', 'stock quantity',
            'quantity', 'qty', 'stock on hand', 'available', 'stock', 'balance', 'count', 'remaining',
        ],
        'price' => [
            'srp php', 'selling price', 'retail price', 'unit price', 'srp', 'price',
        ],
        'unit' => ['unit', 'uom', 'pack unit', 'measurement'],
        'strength' => ['strength', 'dosage strength', 'dose strength', 'dose'],
        'dosage_form' => ['dosage form', 'form', 'preparation', 'type'],
        'sku' => ['sku', 'item code', 'product code', 'stock code', 'code'],
        'barcode' => ['barcode', 'bar code', 'ean', 'upc'],
        'low_stock_threshold' => ['low stock threshold', 'reorder point', 'reorder level', 'minimum stock', 'min stock'],
        'availability' => ['stock status', 'availability', 'status'],
        'brand' => ['brand name', 'brand'],
    ];

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    public function detect(array $rows): DetectedColumnsData
    {
        $best = null;
        $bestScore = 0;

        foreach (array_slice($rows, 0, 25, true) as $index => $row) {
            $headers = array_map(fn (string $value): string => $this->normalize($value), $row);
            $mapping = $this->mapHeaders($headers);
            $score = count($mapping);

            if (! isset($mapping['local_name']) || (! isset($mapping['quantity']) && ! isset($mapping['availability']))) {
                continue;
            }

            if ($score > $bestScore) {
                $best = new DetectedColumnsData($index + 1, $mapping, $row);
                $bestScore = $score;
            }
        }

        if ($best === null) {
            throw new ImportParseException(
                ImportErrorCode::MissingHeader,
                'Could not find a header row with a medicine name and quantity or availability column.',
            );
        }

        return $best;
    }

    /**
     * @param  array<string, int>  $overrides
     */
    public function merge(DetectedColumnsData $detected, array $overrides): DetectedColumnsData
    {
        $mapping = $detected->mapping;

        foreach ($overrides as $canonical => $index) {
            if (! array_key_exists($canonical, self::ALIASES)) {
                continue;
            }

            $mapping[$canonical] = (int) $index;
        }

        return new DetectedColumnsData($detected->headerRow, $mapping, $detected->headers);
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, int>
     */
    private function mapHeaders(array $headers): array
    {
        $mapping = [];
        $used = [];

        foreach (self::ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                foreach ($headers as $index => $header) {
                    if (isset($used[$index]) || $header !== $alias) {
                        continue;
                    }

                    $mapping[$canonical] = $index;
                    $used[$index] = true;

                    continue 3;
                }
            }
        }

        return $mapping;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(['₱', '(', ')', '/', '-', '_', '.', ','], ' ', $value);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }
}
