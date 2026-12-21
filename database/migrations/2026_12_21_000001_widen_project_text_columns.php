<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Schema::defaultStringLength(191) made these columns varchar(191), so saving a longer title failed with
// "Data too long" (500 error). Capstone titles run long: the title gets 500 characters, the others 255.
return new class extends Migration
{
    private const COLUMNS = ['title' => 500, 'client' => 255, 'tech_framework' => 255, 'tech_database' => 255];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            foreach (self::COLUMNS as $column => $length) {
                $table->string($column, $length)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // Not reversed: shrinking the columns would truncate or fail on saved proposals.
    }
};
