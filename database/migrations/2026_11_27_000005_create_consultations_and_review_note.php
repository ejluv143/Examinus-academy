<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The adviser logs each meeting with a team; the guidelines ask for at least two a month.
        Schema::create('consultations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('adviser_id')->constrained('users');
            $table->date('held_on');
            $table->text('notes');
            $table->json('attendee_ids')->nullable();       // team_members.id of those who came
            $table->timestamps();

            $table->index(['project_id', 'held_on']);
        });

        // Why the adviser sent the proposal back; shown to the team until they resubmit.
        Schema::table('projects', function (Blueprint $table) {
            $table->text('review_note')->nullable()->after('plan');
        });
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('review_note'));
        Schema::dropIfExists('consultations');
    }
};
