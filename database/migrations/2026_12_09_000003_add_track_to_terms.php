<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A term is either a capstone term or a system defense term, each with its own teams, projects and defenses.
        Schema::table('terms', function (Blueprint $table) {
            $table->string('track', 10)->default('capstone')->after('semester');
            $table->unique(['school_year', 'semester', 'track']);
        });
        Schema::table('terms', fn (Blueprint $table) => $table->dropUnique(['school_year', 'semester']));
    }

    public function down(): void
    {
        Schema::table('terms', fn (Blueprint $table) => $table->unique(['school_year', 'semester']));
        Schema::table('terms', function (Blueprint $table) {
            $table->dropUnique(['school_year', 'semester', 'track']);
            $table->dropColumn('track');
        });
    }
};
