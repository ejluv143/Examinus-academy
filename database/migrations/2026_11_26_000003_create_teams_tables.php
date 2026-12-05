<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('term_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 60);
            $table->string('join_code', 8)->unique();
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['term_id', 'alias']);
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);                 // pm, analyst, developer, qa, documenter
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();   // set when the student leaves; the row is reused on rejoin
            $table->timestamps();

            $table->unique(['team_id', 'user_id']);
            $table->index(['team_id', 'left_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
