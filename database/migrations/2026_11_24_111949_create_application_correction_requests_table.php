<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('application_correction_requests')) {
            Schema::table('application_correction_requests', function (Blueprint $table): void {
                $table->index(['cvsae_application_id', 'status'], 'app_correction_status_index');
            });

            return;
        }

        Schema::create('application_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cvsae_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->text('requested_correction');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->index(['cvsae_application_id', 'status'], 'app_correction_status_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_correction_requests');
    }
};
