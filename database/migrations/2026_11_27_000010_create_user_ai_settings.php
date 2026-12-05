<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A teacher's own AI connection. The key is stored encrypted and is never shown again.
        Schema::create('user_ai_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 20);          // anthropic, openai or gemini
            $table->string('model', 80);
            $table->text('api_key');                 // encrypted by the model cast
            $table->string('key_hint', 8);           // last characters, so the teacher can recognise it
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_ai_settings');
    }
};
