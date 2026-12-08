<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A customer account may be used on a limited number of devices
     * (browsers). Signing in on one more locks the account on every device
     * until staff unlock it after the customer calls in.
     */
    public function up(): void
    {
        Schema::create('customer_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64);
            $table->text('user_agent')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'token_hash']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('devices_locked_at')->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('devices_locked_at');
        });

        Schema::dropIfExists('customer_devices');
    }
};
