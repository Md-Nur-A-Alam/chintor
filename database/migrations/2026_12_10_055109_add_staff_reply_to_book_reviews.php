<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An official reply from staff, shown under the customer's review.
     */
    public function up(): void
    {
        Schema::table('book_reviews', function (Blueprint $table) {
            $table->text('staff_reply')->nullable()->after('image_url');
            $table->timestamp('replied_at')->nullable()->after('staff_reply');
        });
    }

    public function down(): void
    {
        Schema::table('book_reviews', function (Blueprint $table) {
            $table->dropColumn(['staff_reply', 'replied_at']);
        });
    }
};
