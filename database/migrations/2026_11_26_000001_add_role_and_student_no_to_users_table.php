<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // student, faculty, coordinator, admin. New accounts are students.
            $table->string('role', 20)->default('student')->after('password')->index();
            $table->string('student_no', 30)->nullable()->unique()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['student_no']);
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'student_no']);
        });
    }
};
