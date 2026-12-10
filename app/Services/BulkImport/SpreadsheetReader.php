<?php

namespace App\Services\BulkImport;

use Illuminate\Http\UploadedFile;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Reads an uploaded .xlsx, .csv or .json file into rows keyed by the
 * lower-cased header names. Row numbers match what the admin sees in
 * Excel (header = row 1, first data row = row 2); for JSON they are the
 * 1-based position in the list.
 */
class SpreadsheetReader
{
    public const MAX_ROWS = 1000;

    /**
     * @return list<array{row: int, data: array<string, string>}>
     *
     * @throws RowRejected When the file cannot be read or is too big.
     */
    public function read(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            $rows = match ($extension) {
                'json' => $this->readJson($file->getRealPath()),
                'xlsx' => $this->readSpreadsheet(new XlsxReader, $file->getRealPath()),
                'csv' => $this->readSpreadsheet(new CsvReader, $file->getRealPath()),
                default => throw new RowRejected('শুধু .xlsx, .csv বা .json ফাইল দিন।'),
            };
        } catch (RowRejected $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new RowRejected('ফাইলটি পড়া যায়নি। নমুনা ফাইলের ফরম্যাটের সাথে মিলিয়ে আবার দিন।');
        }

        if (count($rows) > self::MAX_ROWS) {
            throw new RowRejected('একবারে সর্বোচ্চ '.self::MAX_ROWS.'টি সারি দেওয়া যায়। ফাইল ভাগ করে দিন।');
        }

        return $rows;
    }

    /**
     * @return list<array{row: int, data: array<string, string>}>
     */
    private function readJson(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
        $items = is_array($decoded) && array_is_list($decoded) ? $decoded : ($decoded['rows'] ?? null);

        if (! is_array($items)) {
            throw new RowRejected('JSON ফাইলে সারির তালিকা থাকতে হবে।');
        }

        $rows = [];

        foreach (array_values($items) as $index => $item) {
            if (is_array($item)) {
                $rows[] = ['row' => $index + 1, 'data' => $this->normalise($item)];
            }
        }

        return $rows;
    }

    /**
     * @return list<array{row: int, data: array<string, string>}>
     */
    private function readSpreadsheet(XlsxReader|CsvReader $reader, string $path): array
    {
        $reader->open($path);
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $headers = null;
                $number = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $number++;
                    $cells = array_map(fn (mixed $cell): string => $this->cellText($cell), $row->toArray());

                    if ($headers === null) {
                        $headers = array_map(fn (string $header): string => strtolower(trim($header)), $cells);

                        continue;
                    }

                    if (count(array_filter($cells, fn (string $cell): bool => $cell !== '')) === 0) {
                        continue;
                    }

                    $rows[] = ['row' => $number, 'data' => $this->normalise(array_combine($headers, array_pad(array_slice($cells, 0, count($headers)), count($headers), '')))];
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    private function cellText(mixed $cell): string
    {
        if ($cell instanceof \DateTimeInterface) {
            return $cell->format('Y-m-d');
        }

        if (is_bool($cell)) {
            return $cell ? '1' : '0';
        }

        if (is_float($cell) && floor($cell) === $cell) {
            return (string) (int) $cell;
        }

        return trim((string) $cell);
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<string, string>
     */
    private function normalise(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $clean[strtolower(trim((string) $key))] = match (true) {
                is_scalar($value) => trim((string) $value),
                is_array($value) && array_is_list($value) => implode('|', array_filter(array_map(fn (mixed $item): string => is_scalar($item) ? trim((string) $item) : '', $value), fn (string $item): bool => $item !== '')),
                default => '',
            };
        }

        return $clean;
    }
}
