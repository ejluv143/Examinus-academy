<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Test and research instruments a team fills in (functional test cases, usability test, Appendix E)
        // or uploads as a finished file. Structured answers live in `data`; an uploaded file lives on the private disk.
        Schema::create('instruments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->index();            // functional, usability or research
            $table->string('title', 200);
            $table->string('source', 10)->default('app');   // app: filled in here; upload: a finished file
            $table->string('status', 10)->default('draft'); // draft or final (shared with the adviser)
            $table->json('data')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->foreignUuid('created_by')->constrained('users');
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instruments');
    }
};
