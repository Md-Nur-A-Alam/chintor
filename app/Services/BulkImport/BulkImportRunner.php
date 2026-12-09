<?php

namespace App\Services\BulkImport;

use Illuminate\Http\UploadedFile;

/**
 * Runs a file through an importer row by row: good rows are saved, bad or
 * duplicate rows are skipped and listed in the report.
 */
class BulkImportRunner
{
    public function __construct(private readonly SpreadsheetReader $reader) {}

    /**
     * @throws RowRejected When the file as a whole cannot be used.
     */
    public function run(BulkImporter $importer, UploadedFile $file, bool $dryRun = false): ImportReport
    {
        $rows = $this->reader->read($file);

        if ($rows === []) {
            throw new RowRejected('ফাইলে কোনো সারি পাওয়া যায়নি।');
        }

        $missing = array_diff(array_keys($importer->columns()), array_keys($rows[0]['data']));
        $required = array_filter($missing, fn (string $column): bool => ! str_starts_with($importer->columns()[$column], '(ঐচ্ছিক)'));

        if ($required !== []) {
            throw new RowRejected('ফাইলে এই কলাম নেই: '.implode(', ', $required).'। নমুনা ফাইল ডাউনলোড করে সেটার ফরম্যাটে দিন।');
        }

        $importer->prepare();
        $report = new ImportReport($dryRun);

        foreach ($rows as ['row' => $number, 'data' => $data]) {
            try {
                $importer->handle($data, $dryRun);
                $report->created++;

                foreach ($importer->takeWarnings() as $warning) {
                    $report->warn($number, $warning);
                }
            } catch (RowRejected $reason) {
                $importer->takeWarnings();
                $report->reject($number, $reason);
            }
        }

        return $report;
    }
}
