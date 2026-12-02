<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each order line is a printed copy or an e-book. An e-book-only order
 * has no shipping address, so the address columns become optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('format', 10)->default('print')->after('book_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->text('shipping_address')->nullable()->change();
            $table->string('district', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('shipping_address')->nullable(false)->change();
            $table->string('district', 50)->nullable(false)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('format');
        });
    }
};
