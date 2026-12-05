<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One signature on the approval sheet of a defense, recorded by the coordinator.
        Schema::create('approval_signatures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->constrained()->cascadeOnDelete();
            $table->string('signatory', 30);                 // a key from config/approval.php
            $table->string('signer_name', 120);
            $table->date('signed_on');
            $table->foreignUuid('recorded_by')->constrained('users');
            $table->timestamps();

            $table->unique(['defense_id', 'signatory']);
        });

        // The sheet is complete: every signature is in, the scan is uploaded and the revisions are cleared. Final once set.
        Schema::create('approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->foreignUuid('completed_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('approval_signatures');
    }
};
