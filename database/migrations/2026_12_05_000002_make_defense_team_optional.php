<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A defense slot (when, where, which panel) can now exist before a team is attached to it, so it carries its own term.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('defenses', function (Blueprint $table) {
            $table->foreignId('term_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        DB::statement('update defenses set term_id = (select term_id from teams where teams.id = defenses.team_id)');

        Schema::table('defenses', function (Blueprint $table) {
            $table->unsignedBigInteger('term_id')->nullable(false)->change();
            $table->unsignedBigInteger('team_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('defenses')->whereNull('team_id')->delete();

        Schema::table('defenses', function (Blueprint $table) {
            $table->unsignedBigInteger('team_id')->nullable(false)->change();
            $table->dropConstrainedForeignId('term_id');
        });
    }
};
