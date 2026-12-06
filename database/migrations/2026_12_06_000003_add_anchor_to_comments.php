<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            // Where on the page a comment points: the selected text and its boxes as fractions (0 to 1) of the page, so they survive zooming.
            $table->json('anchor')->nullable()->after('page');
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('anchor');
        });
    }
};
