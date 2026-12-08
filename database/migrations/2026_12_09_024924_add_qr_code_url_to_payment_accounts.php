<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A QR code (Bangla QR, bKash, Nagad or Upay) shown with the number
     * once the customer picks that payment method.
     */
    public function up(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->string('qr_code_url', 2048)->nullable()->after('account_number');
        });
    }

    public function down(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->dropColumn('qr_code_url');
        });
    }
};
