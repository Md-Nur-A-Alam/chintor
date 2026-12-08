<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customer accounts share the users table (type "customer"). They sign
     * up with name, phone and password (or Google) and fill in the rest of
     * the profile later; orders and Exam Arena attempts placed while
     * signed in belong to the account.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Google sign-ups have no password until they set one.
            $table->string('password')->nullable()->change();

            $table->string('google_id', 64)->nullable()->unique()->after('email_verified_at');
            $table->string('alt_phone', 20)->nullable()->after('phone');
            $table->unsignedTinyInteger('class_level')->nullable()->after('date_of_birth');
            $table->string('school_name')->nullable()->after('class_level');
            $table->string('district', 50)->nullable()->after('school_name');
            $table->string('upazila', 50)->nullable()->after('district');
            $table->text('address')->nullable()->after('upazila');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('guardian_id')->constrained()->nullOnDelete();
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('lead_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'alt_phone', 'class_level', 'school_name', 'district', 'upazila', 'address']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
