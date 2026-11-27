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
            $table->unique(['academic_session_id', 'matric_no'], 'cvsae_session_matric_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cvsae_applications', function (Blueprint $table): void {
            $table->dropUnique('cvsae_session_matric_unique');
        });
    }
};
