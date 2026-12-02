<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peer_evaluations', function (Blueprint $table) {
            // The coordinator's criterion the rating is for (a rubric_criteria id), '' for one overall rating.
            $table->string('criterion', 20)->default('')->after('subject_id');
            // The new index goes in before the old one is dropped: the foreign key on evaluator_id needs an index to stand on.
            $table->unique(['evaluator_id', 'subject_id', 'criterion'], 'peer_evaluations_unique');
        });
        Schema::table('peer_evaluations', fn (Blueprint $table) => $table->dropUnique(['evaluator_id', 'subject_id']));
    }

    public function down(): void
    {
        // One row per evaluator and subject again: the ratings per criterion have nowhere to go.
        DB::table('peer_evaluations')->where('criterion', '!=', '')->delete();
        Schema::table('peer_evaluations', fn (Blueprint $table) => $table->unique(['evaluator_id', 'subject_id']));
        Schema::table('peer_evaluations', function (Blueprint $table) {
            $table->dropUnique('peer_evaluations_unique');
            $table->dropColumn('criterion');
        });
    }
};
