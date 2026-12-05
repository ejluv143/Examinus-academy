<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The adviser's review of one shared form: what they confirmed after testing the system, a score per
        // rubric criterion, and the decision (approved, or returned for revision).
        Schema::create('instrument_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('instrument_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->constrained('users');
            $table->string('status', 10)->default('pending');  // pending, returned or approved
            $table->json('verification')->nullable();           // item key => {result: confirmed|not_confirmed, note}
            $table->json('scores')->nullable();                 // criterion key => points
            $table->decimal('total', 5, 2)->nullable();         // out of 100
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instrument_reviews');
    }
};
