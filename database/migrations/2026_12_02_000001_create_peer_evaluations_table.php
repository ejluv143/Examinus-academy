<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One member's rating of one member of the same team; evaluator and subject are the same row for a self-rating.
        // A student only ever reads the rows they gave (docs/DESIGN.md, section 9).
        Schema::create('peer_evaluations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('evaluator_id')->constrained('team_members')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained('team_members')->cascadeOnDelete();
            $table->unsignedTinyInteger('score');                 // 1 to 5
            $table->timestamps();

            $table->unique(['evaluator_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peer_evaluations');
    }
};
