<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Staff choose per book whether it is sold as a printed copy, an
     * e-book, or both; until now the e-book was on whenever it had a price.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->boolean('sells_ebook')->default(false)->after('sells_print');
        });

        DB::table('books')->whereNotNull('ebook_regular_price')->update(['sells_ebook' => true]);
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('sells_ebook');
        });
    }
};
