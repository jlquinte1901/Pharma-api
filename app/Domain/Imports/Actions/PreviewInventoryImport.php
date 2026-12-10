<?php

declare(strict_types=1);

namespace App\Domain\Imports\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Support\MedicineNormalizer;
use App\Domain\Imports\DTOs\DetectedColumnsData;
use App\Domain\Imports\DTOs\NormalizedImportRowData;
use App\Domain\Imports\Enums\ImportErrorCode;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Enums\ImportStatus;
use App\Domain\Imports\Exceptions\ImportParseException;
use App\Domain\Imports\Models\InventoryImport;
use App\Domain\Imports\Models\InventoryImportRow;
use App\Domain\Imports\Support\ImportColumnMapper;
use App\Domain\Imports\Support\ImportFileReader;
use App\Domain\Imports\Support\ImportMedicineMatcher;
use App\Domain\Imports\Support\ImportRowNormalizer;
use App\Domain\Imports\Support\ImportStateMachine;
use App\Domain\Inventory\Enums\MatchStatus;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PreviewInventoryImport
{
    public function __construct(
        private readonly ImportFileReader $reader,
        private readonly ImportColumnMapper $mapper,
        private readonly ImportRowNormalizer $normalizer,
        private readonly ImportMedicineMatcher $matcher,
        private readonly MedicineNormalizer $medicineNormalizer,
        private readonly ImportStateMachine $stateMachine,
    ) {}

    /**
     * @param  array<string, int>|null  $mappingOverrides
     */
    public function handle(InventoryImport $import, ?array $mappingOverrides = null): InventoryImport
    {
        if ($import->status === ImportStatus::Completed || $import->status === ImportStatus::Cancelled) {
            return $import;
        }

        if (in_array($import->status, [ImportStatus::Uploaded, ImportStatus::Failed], true)) {
            $import = $this->stateMachine->transition($import, ImportStatus::Parsing);
        } else {
            $import = $this->stateMachine->transition($import, ImportStatus::Previewing);
        }

        $extension = pathinfo($import->original_filename, PATHINFO_EXTENSION);
        [$path, $temporaryPath] = $this->materializeFile($import);

        try {
            $rawRows = $this->reader->read($path, $extension);
        } finally {
            if ($temporaryPath !== null) {
                @unlink($temporaryPath);
            }
        }

        if ($import->status === ImportStatus::Parsing) {
            $import = $this->stateMachine->transition($import, ImportStatus::Parsed);
        }

        $detected = $this->mapper->detect($rawRows);

        if ($mappingOverrides !== null && $mappingOverrides !== []) {
            $detected = $this->mapper->merge($detected, $mappingOverrides);
        }

        if ($import->status === ImportStatus::Parsed) {
            $import = $this->stateMachine->transition($import, ImportStatus::Mapped, [
                'header_row' => $detected->headerRow,
                'column_mapping' => $detected->mapping,
            ]);
        } else {
            $import->forceFill([
                'header_row' => $detected->headerRow,
                'column_mapping' => $detected->mapping,
            ])->save();
        }

        if ($import->status === ImportStatus::Mapped) {
            $import = $this->stateMachine->transition($import, ImportStatus::Previewing);
        }

        $rows = $this->buildRows($import, $rawRows, $detected);
        $counts = $this->counts($rows);

        DB::transaction(function () use ($import, $rows, $counts): void {
            InventoryImportRow::query()
                ->where('import_id', $import->getKey())
                ->delete();

            foreach (array_chunk($rows, 250) as $chunk) {
                InventoryImportRow::query()->insert($chunk);
            }

            $import->forceFill([
                'status' => ImportStatus::Previewed,
                'total_rows' => count($rows),
                'create_count' => $counts['create'],
                'update_count' => $counts['update'],
                'skip_count' => $counts['skip'],
                'reject_count' => $counts['reject'],
                'error_summary' => $this->errorSummary($rows),
                'failure_message' => null,
            ])->save();
        });

        $actor = $import->uploaded_by !== null
            ? User::query()->find($import->uploaded_by)
            : null;
        $organization = Organization::query()->findOrFail($import->organization_id);

        AuditLog::record(
            $actor,
            AuditAction::IMPORT_PREVIEWED,
            $import,
            [],
            $counts,
            $organization,
        );

        return $import->refresh();
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function materializeFile(InventoryImport $import): array
    {
        $diskName = (string) config('imports.disk', 'local');
        $disk = Storage::disk($diskName);

        if ((string) config("filesystems.disks.{$diskName}.driver", 'local') === 'local') {
            return [$disk->path($import->file_path), null];
        }

        $stream = $disk->readStream($import->file_path);

        if ($stream === null) {
            throw new ImportParseException(
                ImportErrorCode::UnreadableFile,
                'The stored import file could not be opened.',
            );
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'pharmaspot-import-');

        if ($temporaryPath === false) {
            throw new ImportParseException(
                ImportErrorCode::UnreadableFile,
                'A temporary file could not be created for the import.',
            );
        }

        $target = fopen($temporaryPath, 'w');

        if ($target === false) {
            throw new ImportParseException(
                ImportErrorCode::UnreadableFile,
                'A temporary file could not be opened for the import.',
            );
        }

        stream_copy_to_stream($stream, $target);
        fclose($target);
        fclose($stream);

        return [$temporaryPath, $temporaryPath];
    }

    /**
     * @param  array<int, array<int, string>>  $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function buildRows(InventoryImport $import, array $rawRows, DetectedColumnsData $detected): array
    {
        $organization = Organization::query()->findOrFail($import->organization_id);
        $rows = [];
        $seen = [];
        $now = now();

        $dataRows = array_slice($rawRows, $detected->headerRow);
        $rowNumber = $detected->headerRow;

        foreach ($dataRows as $rawRow) {
            $rowNumber++;

            if ($this->normalizer->isBlank($rawRow)) {
                continue;
            }

            $raw = $this->rawData($rawRow, $detected);

            if ($this->normalizer->isSummaryRow($rawRow)) {
                $rows[] = $this->rowPayload($import, $rowNumber, $raw, ImportRowAction::Skip, null, $now);

                continue;
            }

            try {
                $normalized = $this->normalizer->normalize($rawRow, $detected->mapping);
            } catch (ImportParseException $exception) {
                $rows[] = $this->rowPayload(
                    $import,
                    $rowNumber,
                    $raw,
                    ImportRowAction::Reject,
                    null,
                    $now,
                    $exception->errorCode,
                    $exception->getMessage(),
                );

                continue;
            }

            $duplicateKey = $this->duplicateKey($normalized->sku, $normalized->barcode, $normalized->matchName, $normalized->strength, $normalized->dosageForm, $normalized->unit);

            if (isset($seen[$duplicateKey])) {
                $rows[] = $this->rowPayload(
                    $import,
                    $rowNumber,
                    $raw,
                    ImportRowAction::Skip,
                    $normalized,
                    $now,
                    ImportErrorCode::DuplicateRow,
                    'This row duplicates an earlier row in the same file.',
                );

                continue;
            }

            $seen[$duplicateKey] = true;

            $match = $this->matcher->match($organization, $normalized);
            $existing = $this->existingItem($import, $normalized->sku, $match['product_id'], $normalized->localName, $normalized->unit);

            $matchStatus = $match['match_status'];
            $action = $existing !== null ? ImportRowAction::Update : ImportRowAction::Create;

            $rows[] = $this->rowPayload(
                $import,
                $rowNumber,
                $raw,
                $action,
                $normalized,
                $now,
                null,
                null,
                $matchStatus,
                $match['medicine_id'],
                $match['product_id'],
                $match['candidates'],
                $existing?->getKey(),
            );
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<string, mixed>
     */
    private function rowPayload(
        InventoryImport $import,
        int $rowNumber,
        array $raw,
        ImportRowAction $action,
        ?NormalizedImportRowData $normalized,
        \DateTimeInterface $now,
        ?ImportErrorCode $errorCode = null,
        ?string $errorMessage = null,
        MatchStatus $matchStatus = MatchStatus::Unmatched,
        ?string $medicineId = null,
        ?string $productId = null,
        array $candidates = [],
        ?string $inventoryItemId = null,
    ): array {
        return [
            'id' => (string) Str::uuid(),
            'import_id' => $import->getKey(),
            'organization_id' => $import->organization_id,
            'row_number' => $rowNumber,
            'raw_data' => json_encode($raw, JSON_THROW_ON_ERROR),
            'normalized_data' => $normalized !== null
                ? json_encode($this->normalizedArray($normalized), JSON_THROW_ON_ERROR)
                : null,
            'match_candidates' => $candidates !== [] ? json_encode($candidates, JSON_THROW_ON_ERROR) : null,
            'matched_medicine_id' => $medicineId,
            'matched_product_id' => $productId,
            'match_status' => $matchStatus->value,
            'action' => $action->value,
            'error_code' => $errorCode?->value,
            'error_message' => $errorMessage,
            'inventory_item_id' => $inventoryItemId,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedArray(NormalizedImportRowData $normalized): array
    {
        return [
            'local_name' => $normalized->localName,
            'match_name' => $normalized->matchName,
            'strength' => $normalized->strength,
            'dosage_form' => $normalized->dosageForm,
            'quantity' => $normalized->quantity,
            'unit' => $normalized->unit,
            'price' => $normalized->price,
            'sku' => $normalized->sku,
            'barcode' => $normalized->barcode,
            'low_stock_threshold' => $normalized->lowStockThreshold,
            'availability_mode' => $normalized->availabilityMode->value,
            'manual_status' => $normalized->manualStatus?->value,
            'mapped_fields' => $normalized->mappedFields,
        ];
    }

    /**
     * @param  array<int, string>  $rawRow
     * @return array<string, mixed>
     */
    private function rawData(array $rawRow, DetectedColumnsData $detected): array
    {
        $raw = [];

        foreach ($detected->headers as $index => $header) {
            $key = trim($header);
            $raw[$key !== '' ? $key : 'column_'.$index] = $rawRow[$index] ?? '';
        }

        return $raw;
    }

    private function existingItem(
        InventoryImport $import,
        ?string $sku,
        ?string $productId,
        string $localName,
        string $unit,
    ): ?InventoryItem {
        $query = InventoryItem::query()
            ->where('organization_id', $import->organization_id)
            ->where('branch_id', $import->branch_id);

        if ($sku !== null) {
            return $query->where('sku', $sku)->first();
        }

        if ($productId !== null) {
            $existing = (clone $query)->where('product_id', $productId)->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        return $query
            ->whereRaw('lower(local_name) = ?', [mb_strtolower($localName)])
            ->where('unit', $unit)
            ->first();
    }

    private function duplicateKey(
        ?string $sku,
        ?string $barcode,
        string $matchName,
        ?string $strength,
        ?string $form,
        string $unit,
    ): string {
        if ($sku !== null) {
            return 'sku:'.$sku;
        }

        if ($barcode !== null) {
            return 'barcode:'.$barcode;
        }

        return 'name:'.$this->medicineNormalizer->normalizeName($matchName)
            .'|'.($strength ?? '-')
            .'|'.($form ?? '-')
            .'|'.$unit;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{create: int, update: int, skip: int, reject: int}
     */
    private function counts(array $rows): array
    {
        $counts = ['create' => 0, 'update' => 0, 'skip' => 0, 'reject' => 0];

        foreach ($rows as $row) {
            if ($row['action'] === ImportRowAction::Create->value) {
                $counts['create']++;
            } elseif ($row['action'] === ImportRowAction::Update->value) {
                $counts['update']++;
            } elseif ($row['action'] === ImportRowAction::Skip->value) {
                $counts['skip']++;
            } elseif ($row['action'] === ImportRowAction::Reject->value) {
                $counts['reject']++;
            }
        }

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function errorSummary(array $rows): array
    {
        $summary = [];

        foreach ($rows as $row) {
            if ($row['error_code'] === null) {
                continue;
            }

            $summary[$row['error_code']] = ($summary[$row['error_code']] ?? 0) + 1;
        }

        return $summary;
    }
}
