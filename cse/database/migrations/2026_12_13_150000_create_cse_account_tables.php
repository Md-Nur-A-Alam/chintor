<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSE Pathway sign-in and personal progress, in the "cse" database.
 *
 * cse_admins    who may sign in (the owner); a separate login from Chintor's.
 * cse_progress  the owner's progress kept on the server so it follows them
 *               to any device: answers, topics ticked, universities starred.
 *               One JSON row per admin and key.
 */
return new class extends Migration
{
    protected $connection = 'cse';

    public function up(): void
    {
        Schema::connection('cse')->create('cse_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_progress', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->string('key', 30);
            $table->json('data');
            $table->timestamp('updated_at')->nullable();

            $table->unique(['admin_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::connection('cse')->dropIfExists('cse_progress');
        Schema::connection('cse')->dropIfExists('cse_admins');
    }
};
