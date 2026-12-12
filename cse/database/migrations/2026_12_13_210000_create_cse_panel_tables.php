<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CSE Pathway owner panel, in the "cse" database.
 *
 * cse_materials     uploaded study files (PDFs). The files stay in
 *                   storage/app/private/cse/materials/{folder}/; this is the
 *                   list. Rows are copied from the old "materials" document.
 * cse_events        dates to keep: application deadlines, written exams,
 *                   vivas, results, admission windows.
 * cse_applications  the owner's own applications and where each one stands.
 */
return new class extends Migration
{
    protected $connection = 'cse';

    public function up(): void
    {
        Schema::connection('cse')->create('cse_materials', function (Blueprint $table) {
            $table->id();
            $table->string('folder', 60)->index();
            $table->string('folder_name');
            $table->string('folder_name_bn')->nullable();
            $table->string('title');
            $table->string('file_name', 160);
            $table->unsignedBigInteger('bytes')->default(0);
            $table->string('source')->nullable();
            $table->date('added_on')->nullable();
            $table->timestamps();

            $table->unique(['folder', 'file_name']);
        });

        Schema::connection('cse')->create('cse_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('university')->nullable();
            $table->string('kind', 20)->default('deadline');
            $table->date('date')->index();
            $table->string('time', 5)->nullable();
            $table->string('url', 500)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_id')->nullable()->index();
            $table->string('university');
            $table->string('post');
            $table->string('stage', 20)->default('planned')->index();
            $table->date('applied_on')->nullable();
            $table->string('next_step')->nullable();
            $table->date('next_date')->nullable();
            $table->json('checklist')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $this->copyMaterialsDocument();
    }

    public function down(): void
    {
        Schema::connection('cse')->dropIfExists('cse_applications');
        Schema::connection('cse')->dropIfExists('cse_events');
        Schema::connection('cse')->dropIfExists('cse_materials');
    }

    /**
     * The materials list used to be one JSON document; each file becomes a row.
     */
    private function copyMaterialsDocument(): void
    {
        if (! Schema::connection('cse')->hasTable('cse_documents')) {
            return;
        }

        $json = DB::connection('cse')->table('cse_documents')->where('key', 'materials')->value('data');
        $folders = json_decode((string) $json, true)['folders'] ?? [];

        foreach ($folders as $folder) {
            foreach ($folder['files'] ?? [] as $file) {
                DB::connection('cse')->table('cse_materials')->insertOrIgnore([
                    'folder' => $folder['id'],
                    'folder_name' => $folder['name']['en'] ?? $folder['id'],
                    'folder_name_bn' => $folder['name']['bn'] ?? null,
                    'title' => $file['title'] ?? $file['name'],
                    'file_name' => $file['name'],
                    'bytes' => (int) ($file['bytes'] ?? 0),
                    'source' => $file['source']['en'] ?? null,
                    'added_on' => $file['added'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
