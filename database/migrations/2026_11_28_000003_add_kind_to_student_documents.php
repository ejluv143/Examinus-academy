<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_documents', function (Blueprint $table) {
            // 'text' = Markdown written in the simple editor; 'word' = a .docx edited in WordCraft (kept on the private disk).
            $table->string('kind', 10)->default('text')->after('title');
            $table->string('docx_path')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('student_documents', function (Blueprint $table) {
            $table->dropColumn(['kind', 'docx_path']);
        });
    }
};
