<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per rubric in config/project_rubrics.php; a super admin switches it on or off. No row means off.
        Schema::create('project_rubrics', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_rubrics');
    }
};
