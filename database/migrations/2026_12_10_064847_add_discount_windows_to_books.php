<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A discount may run for a limited time: with an end time it switches
     * itself off, with a start time it can be set up ahead. Without either
     * the discounted price stays on (as before).
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->timestamp('discount_starts_at')->nullable();
            $table->timestamp('discount_ends_at')->nullable();
            $table->timestamp('ebook_discount_starts_at')->nullable();
            $table->timestamp('ebook_discount_ends_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn(['discount_starts_at', 'discount_ends_at', 'ebook_discount_starts_at', 'ebook_discount_ends_at']);
        });
    }
};
