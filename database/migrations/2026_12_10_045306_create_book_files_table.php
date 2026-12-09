<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Files uploaded in bulk for books (covers, PDFs, HTML readers). A
     * file is "unused" until it is linked to a book, either by the bulk
     * book upload (matching the file name) or by hand on the book form.
     */
    public function up(): void
    {
        Schema::create('book_files', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);
            $table->string('name');
            $table->string('name_key');
            $table->string('disk', 20);
            $table->string('path');
            $table->string('url', 2048)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['kind', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_files');
    }
};
