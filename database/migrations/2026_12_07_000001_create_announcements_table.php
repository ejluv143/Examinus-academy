<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('body');
            $table->string('audience', 20)->default('everyone');   // everyone | students | faculty
            $table->date('expires_on')->nullable();                // last day it is shown; empty = until deleted
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['audience', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
