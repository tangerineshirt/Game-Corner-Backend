<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim')->unique()->after('name');
            $table->timestamp('email_verified_at')->nullable()->change();
            $table->unsignedTinyInteger('semester')->nullable()->after('password');
            $table->string('program_studi')->nullable()->after('semester');
            $table->decimal('ipk', 3, 2)->nullable()->after('program_studi'); // 0.00 - 4.00
            $table->string('khs_path')->nullable()->after('ipk');
            $table->boolean('gpa_verified')->default(false)->after('khs_path');
            $table->string('role')->default('student')->after('gpa_verified'); // student|staff|admin
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nim', 'semester', 'program_studi', 'ipk', 'khs_path', 'gpa_verified', 'role']);
        });
    }
};
