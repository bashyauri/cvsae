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
        Schema::create('application_allocation_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cvsae_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('old_trade_id')->nullable()->constrained('trades')->nullOnDelete();
            $table->foreignId('old_trade_group_id')->nullable()->constrained('trade_groups')->nullOnDelete();
            $table->foreignId('new_trade_id')->nullable()->constrained('trades')->nullOnDelete();
            $table->foreignId('new_trade_group_id')->nullable()->constrained('trade_groups')->nullOnDelete();
            $table->string('change_type', 32);
            $table->text('reason')->nullable();
            $table->index(['cvsae_application_id', 'created_at'], 'allocation_change_app_time_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_allocation_changes');
    }
};
