<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One member's optional note about a teammate, given with the peer evaluation. Like the ratings, only the
        // team's adviser and the coordinator read it; the teammate it is about never does.
        Schema::create('peer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluator_id')->constrained('team_members')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('team_members')->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();

            $table->unique(['evaluator_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peer_notes');
    }
};
