<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A team can now run its own consultation: the start and end are stamped by the server, not typed in.
        Schema::table('consultations', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('held_on');
            $table->timestamp('ended_at')->nullable()->after('started_at');
            $table->string('topic', 160)->nullable()->after('ended_at');
            $table->foreignUuid('started_by')->nullable()->after('topic')->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable()->change();     // a live session gets its notes when it ends
            $table->index(['project_id', 'ended_at']);
        });

        // Who was in the room, and when each person was marked present.
        Schema::create('consultation_attendances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('team_member_id')->constrained('team_members')->cascadeOnDelete();
            $table->foreignUuid('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_in_at');
            $table->unique(['consultation_id', 'team_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_attendances');
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'ended_at']);
            $table->dropConstrainedForeignId('started_by');
            $table->dropColumn(['started_at', 'ended_at', 'topic']);
        });
    }
};
