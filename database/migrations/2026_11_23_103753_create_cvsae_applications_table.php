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
        Schema::create('cvsae_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_reference', 40)->unique();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('registration_account_id');
            $table->string('matric_no', 20);
            $table->string('application_type', 20);
            $table->string('surname', 50);
            $table->string('other_names', 100);
            $table->string('department', 100)->nullable();
            $table->string('level', 20)->nullable();
            $table->string('sex', 20)->nullable();
            $table->string('date_of_birth', 30)->nullable();
            $table->string('phone_number', 20);
            $table->string('email', 200)->nullable();
            $table->string('student_programme', 20);
            $table->foreignId('first_choice_trade_id')->nullable()->constrained('trades')->restrictOnDelete();
            $table->foreignId('second_choice_trade_id')->nullable()->constrained('trades')->restrictOnDelete();
            $table->string('carry_over_trade', 100)->nullable();
            $table->string('passport_filename', 100)->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('allocated_trade_id')->nullable()->constrained('trades')->restrictOnDelete();
            $table->foreignId('trade_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('coordinator_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('coordinator_name', 100)->nullable();
            $table->dateTime('coordinator_verified_at')->nullable();
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('student_acknowledged_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('allocated_at')->nullable();
            $table->text('staff_notes')->nullable();
            $table->index(['academic_session_id', 'matric_no']);
            $table->index(['academic_session_id', 'status']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cvsae_applications');
    }
};
