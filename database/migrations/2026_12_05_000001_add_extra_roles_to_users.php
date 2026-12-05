<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One account can hold more than one role. `role` stays the main one; this lists the extra ones
        // (coordinator, faculty, panel). Only a super admin sets it.
        Schema::table('users', function (Blueprint $table) {
            $table->json('extra_roles')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('extra_roles');
        });
    }
};
