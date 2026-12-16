<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One Research Compass search by a student. Only counted for the daily limit, so the text is kept short.
        Schema::create('compass_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 10); // topic | claim
            $table->string('query', 300);
            $table->timestamps();

            $table->index(['user_id', 'mode', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compass_searches');
    }
};
