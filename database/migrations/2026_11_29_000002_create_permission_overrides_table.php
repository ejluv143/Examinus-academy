<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only the differences from the defaults in App\Enums\Permission. No row means "use the default".
        Schema::create('permission_overrides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('role', 20);
            $table->string('permission', 60);
            $table->boolean('granted');
            $table->timestamps();

            $table->unique(['role', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_overrides');
    }
};
