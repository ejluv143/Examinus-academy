<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A student's library: papers saved from Research Compass, kept as a small snapshot so they outlive the search.
        Schema::create('compass_saved_papers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('openalex_id', 64);
            $table->string('title', 500);
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('authors', 300)->nullable();
            $table->string('url', 500)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'openalex_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compass_saved_papers');
    }
};
