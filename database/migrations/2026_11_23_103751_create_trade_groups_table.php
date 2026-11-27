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
        Schema::create('trade_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trade_id')->constrained()->cascadeOnDelete();
            $table->string('code', 1);
            $table->string('day_of_week', 12);
            $table->string('period', 10);
            $table->unsignedSmallInteger('capacity')->default(20);
            $table->unique(['academic_session_id', 'trade_id', 'code']);
            $table->index(['academic_session_id', 'trade_id', 'period']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trade_groups');
    }
};
