<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One score by one person for one part of a defense. team_member_id is 0 for a score about the whole team.
        Schema::create('evaluation_scores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('scorer_id')->constrained('users');
            $table->string('part', 20);
            $table->uuid('team_member_id')->default('00000000-0000-0000-0000-000000000000');
            $table->decimal('score', 5, 2);
            $table->timestamps();

            $table->unique(['defense_id', 'scorer_id', 'part', 'team_member_id'], 'evaluation_scores_unique');
        });

        // The result for one student once the chair issues the verdict. It is final: nothing edits it afterwards.
        Schema::create('grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('team_member_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                         // proposal or final
            $table->json('components');                         // part key => the averaged score that counted
            $table->decimal('total', 5, 2);
            $table->string('verdict', 40);
            $table->foreignUuid('issued_by')->constrained('users');
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['defense_id', 'team_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
        Schema::dropIfExists('evaluation_scores');
    }
};
