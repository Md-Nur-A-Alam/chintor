<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Books are sold as a printed copy (couriered) and/or an e-book (read
 * online or downloaded after payment). A bundle (e.g. all four volumes)
 * is a book of its own that contains other books.
 *
 * The e-book files live on the private disk (storage/app/private), never
 * under public/, and are served only to verified orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->boolean('is_bundle')->default(false)->after('slug');
            $table->boolean('sells_print')->default(true)->after('stock_quantity');
            $table->unsignedInteger('ebook_regular_price')->nullable()->after('sells_print');
            $table->unsignedInteger('ebook_discounted_price')->nullable()->after('ebook_regular_price');
            $table->string('ebook_pdf_path')->nullable()->after('ebook_discounted_price');
            $table->string('ebook_reader_path')->nullable()->after('ebook_pdf_path');
        });

        Schema::create('book_bundle_items', function (Blueprint $table) {
            $table->foreignId('bundle_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->primary(['bundle_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_bundle_items');

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['is_bundle', 'sells_print', 'ebook_regular_price', 'ebook_discounted_price', 'ebook_pdf_path', 'ebook_reader_path']);
        });
    }
};
