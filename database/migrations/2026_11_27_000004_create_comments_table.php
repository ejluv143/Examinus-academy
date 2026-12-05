<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('document_version_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('author_id')->constrained('users');
            $table->foreignUuid('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();  // a reply points at its thread's first comment
            $table->unsignedSmallInteger('page')->nullable();                                         // PDF page the comment is about
            $table->text('body');
            $table->string('status', 10)->default('open');                                            // open or resolved; kept on the first comment of a thread
            $table->foreignUuid('resolved_by')->nullable()->constrained('users');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['document_version_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
