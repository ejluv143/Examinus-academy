<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reference Watch: one row per problem found with a source a student keeps (retracted, corrected, an expression of concern).
        Schema::create('reference_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ref', 120);
            $table->string('kind', 20);
            $table->string('title', 500);
            $table->string('url', 500)->nullable();
            $table->string('detail', 500)->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'ref', 'kind']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('reference_watch_email')->default(true);
            $table->timestamp('reference_watch_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['reference_watch_email', 'reference_watch_checked_at']));
        Schema::dropIfExists('reference_alerts');
    }
};
