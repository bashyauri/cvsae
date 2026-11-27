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
            $table->string('uploaded_passport_path')->nullable()->after('passport_filename');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cvsae_applications', function (Blueprint $table): void {
            $table->dropColumn('uploaded_passport_path');
        });
    }
};
