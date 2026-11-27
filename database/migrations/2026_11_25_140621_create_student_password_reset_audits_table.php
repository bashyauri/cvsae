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
        Schema::create('student_password_reset_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cvsae_application_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reset_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('registration_account_id');
            $table->string('matric_no', 20);
            $table->string('method', 40)->default('registration_phone');
            $table->text('reason');
            $table->timestamp('reset_at');
            $table->index(['student_id', 'reset_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_password_reset_audits');
    }
};
