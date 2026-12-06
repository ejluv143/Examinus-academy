<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** An archived defense keeps its panel and scores but frees its team's slot, so the defense can be scheduled again. */
    public function up(): void
    {
        Schema::table('defenses', function (Blueprint $table) {
            $table->unsignedBigInteger('archived_team_id')->nullable()->after('team_id');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('defenses', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('archived_team_id');
        });
    }
};
