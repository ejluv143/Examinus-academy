<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('school_year', 9);          // 2026-2027
            $table->unsignedTinyInteger('semester');   // 1 or 2
            $table->string('label', 60);               // AY 2026–2027 • Term 1
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['school_year', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms');
    }
};
