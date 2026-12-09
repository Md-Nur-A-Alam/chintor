<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BulkImport\BookImporter;
use App\Services\BulkImport\BulkImporter;
use App\Services\BulkImport\BulkImportRunner;
use App\Services\BulkImport\QuestionImporter;
use App\Services\BulkImport\RowRejected;
use App\Services\BulkImport\VideoImporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Bulk upload of videos, questions (and later books) from an Excel, CSV or
 * JSON file. Good rows are saved; bad or duplicate rows are listed with the
 * row number and the reason so they can be fixed and re-uploaded.
 */
class BulkImportController extends Controller
{
    /**
     * @var array<string, class-string<BulkImporter>>
     */
    private const Importers = [
        'videos' => VideoImporter::class,
        'questions' => QuestionImporter::class,
        'books' => BookImporter::class,
    ];

    public function show(Request $request, string $type): View
    {
        return view('admin.bulk-import.show', ['importer' => $this->importer($request, $type), 'report' => null]);
    }

    public function import(Request $request, string $type, BulkImportRunner $runner): View
    {
        $importer = $this->importer($request, $type);

        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,csv,json', 'max:2048'],
        ], [
            'file.required' => 'একটি ফাইল বাছুন।',
            'file.extensions' => 'শুধু .xlsx, .csv বা .json ফাইল দিন।',
            'file.max' => 'ফাইল ২ MB-এর বেশি হতে পারবে না।',
        ]);

        try {
            $report = $runner->run($importer, $request->file('file'), $request->boolean('dry_run'));
        } catch (RowRejected $exception) {
            return view('admin.bulk-import.show', ['importer' => $importer, 'report' => null, 'fileError' => $exception->getMessage()]);
        }

        return view('admin.bulk-import.show', ['importer' => $importer, 'report' => $report]);
    }

    public function sample(Request $request, string $type, string $format): BinaryFileResponse|Response
    {
        $importer = $this->importer($request, $type);
        $headers = array_keys($importer->columns());
        $rows = array_map(fn (array $row): array => array_map(fn (string $column): string => $row[$column] ?? '', $headers), $importer->sampleRows());

        abort_unless(in_array($format, ['xlsx', 'json'], true), 404);

        if ($format === 'json') {
            return response(json_encode(array_map(fn (array $row): array => array_combine($headers, $row), $rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Content-Disposition' => "attachment; filename=\"{$type}-sample.json\"",
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'sample');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return response()->download($path, "{$type}-sample.xlsx")->deleteFileAfterSend();
    }

    private function importer(Request $request, string $type): BulkImporter
    {
        $class = self::Importers[$type] ?? null;
        abort_if($class === null, 404);

        $importer = app($class);
        abort_unless($request->user()?->can($importer->permission()), 403);

        return $importer;
    }
}
