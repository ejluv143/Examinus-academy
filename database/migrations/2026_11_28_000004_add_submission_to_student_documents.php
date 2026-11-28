<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_documents', function (Blueprint $table) {
            // Set when the document is sent in as a deliverable; from then on it is locked.
            $table->string('submitted_code', 8)->nullable();
            $table->unsignedInteger('submitted_version')->nullable();
            $table->timestamp('submitted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('student_documents', function (Blueprint $table) {
            $table->dropColumn(['submitted_code', 'submitted_version', 'submitted_at']);
        });
    }
};
