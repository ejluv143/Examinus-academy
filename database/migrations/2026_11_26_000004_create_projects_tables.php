<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('term_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->nullable()->unique();   // CP-2026-001, assigned when the proposal is submitted
            $table->string('title')->nullable();
            $table->string('category', 30)->nullable();
            $table->text('scope')->nullable();
            $table->text('limitations')->nullable();
            $table->text('plan')->nullable();                   // design and development plan
            $table->string('status', 30)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_staff', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                          // adviser (panel roles come in phase 4)
            $table->timestamps();

            $table->unique(['project_id', 'user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_staff');
        Schema::dropIfExists('projects');
    }
};
