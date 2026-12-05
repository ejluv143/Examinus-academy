<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A team's proposal hearing or final defense, with when and where it happens.
        Schema::create('defenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                     // proposal or final
            $table->dateTime('scheduled_at');
            $table->string('venue', 120);
            $table->timestamps();

            $table->unique(['team_id', 'kind']);
            $table->index('scheduled_at');
        });

        // Who sits on the panel: one chair, two members and an optional content expert.
        Schema::create('panel_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);                     // chair, member or expert
            $table->timestamps();

            $table->unique(['defense_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panel_members');
        Schema::dropIfExists('defenses');
    }
};
