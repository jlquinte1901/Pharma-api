<?php

declare(strict_types=1);

namespace App\Domain\Imports\Support;

use App\Domain\Imports\Enums\ImportErrorCode;
use App\Domain\Imports\Exceptions\ImportParseException;
use DateTimeInterface;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

final class ImportFileReader
{
    /**
     * @return array<int, array<int, string>>
     */
    public function read(string $path, string $extension): array
    {
        $extension = mb_strtolower($extension);

        if (! in_array($extension, ['csv', 'xlsx', 'ods'], true)) {
            throw new ImportParseException(
                ImportErrorCode::UnsupportedFile,
                'Only CSV, XLSX, and ODS files are supported. Convert legacy .xls files to .xlsx first.',
            );
        }

        try {
            $reader = match ($extension) {
                'csv' => new CsvReader(new CsvOptions(FIELD_DELIMITER: $this->detectDelimiter($path))),
                'ods' => new OdsReader,
                default => new XlsxReader,
            };

            $reader->open($path);
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map($this->stringify(...), $row->toArray());

                    if (count($rows) > (int) config('imports.max_rows', 20000)) {
                        throw new ImportParseException(
                            ImportErrorCode::UnreadableFile,
                            'The file contains more rows than the import limit.',
                        );
                    }
                }

                break;
            }

            $reader->close();

            return $rows;
        } catch (ImportParseException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ImportParseException(
                ImportErrorCode::UnreadableFile,
                'The file could not be read: '.$exception->getMessage(),
            );
        }
    }

    private function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        $line = $handle !== false ? (string) fgets($handle) : '';
        if ($handle !== false) {
            fclose($handle);
        }

        $candidates = [',' => 0, ';' => 0, "\t" => 0];

        foreach (array_keys($candidates) as $delimiter) {
            $candidates[$delimiter] = substr_count($line, $delimiter);
        }

        arsort($candidates);
        $delimiter = (string) array_key_first($candidates);

        return $candidates[$delimiter] > 0 ? $delimiter : ',';
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        }

        return trim((string) $value);
    }
}
