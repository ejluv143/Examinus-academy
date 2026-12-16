<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A Compass search is now saved with its answer, so a student can come back to "Your searches".
        Schema::table('compass_searches', function (Blueprint $table) {
            $table->unsignedInteger('total')->default(0)->after('query'); // papers that match, of which up to 150 are kept
            $table->json('data')->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('compass_searches', function (Blueprint $table) {
            $table->dropColumn(['total', 'data']);
        });
    }
};
