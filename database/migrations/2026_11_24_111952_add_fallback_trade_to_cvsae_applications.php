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
        Schema::table('cvsae_applications', function (Blueprint $table): void {
            $table->foreignId('fallback_trade_id')->nullable()->after('second_choice_trade_id')->constrained('trades')->restrictOnDelete();
            $table->foreignId('waitlist_trade_id')->nullable()->after('fallback_trade_id')->constrained('trades')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cvsae_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('waitlist_trade_id');
            $table->dropConstrainedForeignId('fallback_trade_id');
        });
    }
};
