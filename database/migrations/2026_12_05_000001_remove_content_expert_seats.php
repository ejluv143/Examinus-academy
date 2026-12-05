<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The content expert seat is gone: a panel is a chair and members only.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('panel_members')->where('role', 'expert')->delete();
    }

    public function down(): void
    {
        // The removed seats cannot be restored.
    }
};
