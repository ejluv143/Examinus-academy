<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // System defenses use kinds such as system_architecture, longer than proposal or final.
        Schema::table('defenses', fn (Blueprint $table) => $table->string('kind', 40)->change());
        Schema::table('grades', fn (Blueprint $table) => $table->string('kind', 40)->change());
    }

    public function down(): void
    {
        Schema::table('defenses', fn (Blueprint $table) => $table->string('kind', 10)->change());
        Schema::table('grades', fn (Blueprint $table) => $table->string('kind', 10)->change());
    }
};
