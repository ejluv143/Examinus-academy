<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_member_id')->constrained()->cascadeOnDelete();
            $table->date('week_of');                              // the Monday of the week
            $table->text('body');
            $table->decimal('hours', 4, 1)->default(0);
            $table->timestamp('adviser_ack_at')->nullable();     // the adviser's acknowledgement comes with the adviser screens
            $table->timestamps();

            $table->unique(['team_member_id', 'week_of']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
