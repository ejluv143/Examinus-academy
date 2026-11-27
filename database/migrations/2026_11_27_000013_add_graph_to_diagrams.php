<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The visual editor's boxes, arrows and positions. The Mermaid text in `source` is generated from it.
        Schema::table('diagrams', function (Blueprint $table) {
            $table->json('graph')->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('diagrams', fn (Blueprint $table) => $table->dropColumn('graph'));
    }
};
