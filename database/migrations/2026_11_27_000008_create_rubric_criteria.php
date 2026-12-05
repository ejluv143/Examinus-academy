<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The coordinator's criteria for a part of an evaluation form. Each is rated 1 to 5 and carries a weight in
        // percent; a part's criteria add up to 100 (SIC Capstone Project Review Guide, ISO/IEC 25010:2023).
        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kind', 10);                  // proposal or final
            $table->string('part', 20);                  // a part key from config/grading.php
            $table->string('label', 160);
            $table->decimal('weight', 5, 2);             // percent of the part
            $table->text('description')->nullable();     // what it means in practice
            $table->json('checklist')->nullable();       // review questions the panelist works through
            $table->text('evidence')->nullable();        // suggested evidence to look at
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['kind', 'part', 'position']);
        });

        // The criteria a defense was scored with, copied when its first score is saved so later edits never change it.
        Schema::table('defenses', fn (Blueprint $table) => $table->json('rubric')->nullable()->after('venue'));

        Schema::table('evaluation_scores', function (Blueprint $table) {
            $table->string('criterion', 40)->default('')->after('part');      // criterion key inside the defense's rubric, '' for a single score
            // The new index goes in before the old one is dropped: the foreign key on defense_id needs an index to stand on.
            $table->unique(['defense_id', 'scorer_id', 'part', 'criterion', 'team_member_id'], 'evaluation_scores_unique_v2');
        });
        Schema::table('evaluation_scores', fn (Blueprint $table) => $table->dropUnique('evaluation_scores_unique'));

        // Defects found during a review, with the action required and whether it was verified (guide, section 8).
        Schema::create('findings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('raised_by')->constrained('users');
            $table->string('characteristic', 160)->nullable();
            $table->text('finding');
            $table->string('severity', 10);              // minor, major or critical
            $table->text('corrective_action');
            $table->string('status', 10)->default('open');   // open or verified
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('findings');
        Schema::table('evaluation_scores', fn (Blueprint $table) => $table->unique(['defense_id', 'scorer_id', 'part', 'team_member_id'], 'evaluation_scores_unique'));
        Schema::table('evaluation_scores', function (Blueprint $table) {
            $table->dropUnique('evaluation_scores_unique_v2');
            $table->dropColumn('criterion');
        });
        Schema::table('defenses', fn (Blueprint $table) => $table->dropColumn('rubric'));
        Schema::dropIfExists('rubric_criteria');
    }
};
