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
        Schema::create('trade_waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cvsae_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('trade_id')->constrained()->restrictOnDelete();
            $table->foreignId('offered_group_id')->nullable()->constrained('trade_groups')->nullOnDelete();
            $table->string('status', 20)->default('waiting');
            $table->timestamp('waitlisted_at');
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->unique(['cvsae_application_id', 'trade_id']);
            $table->index(['academic_session_id', 'trade_id', 'status', 'waitlisted_at'], 'trade_waitlist_queue_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trade_waitlist_entries');
    }
};
