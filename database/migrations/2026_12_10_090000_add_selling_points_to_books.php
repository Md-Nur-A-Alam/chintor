<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->json('audience')->nullable()->after('table_of_contents');
            $table->json('learnings')->nullable()->after('audience');
            $table->json('highlights')->nullable()->after('learnings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn(['audience', 'learnings', 'highlights']);
        });
    }
};
