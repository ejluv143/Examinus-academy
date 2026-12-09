<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('tech_framework')->nullable()->after('client');
            $table->string('tech_database')->nullable()->after('tech_framework');
            $table->string('tech_controllers', 500)->nullable()->after('tech_database');
            $table->string('tech_sensors', 500)->nullable()->after('tech_controllers');
        });
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn(['tech_framework', 'tech_database', 'tech_controllers', 'tech_sensors']));
    }
};
