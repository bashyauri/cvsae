<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use Illuminate\Database\Seeder;

class AcademicSessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        AcademicSession::query()->updateOrCreate(
            ['name' => '2026/2027'],
            ['is_active' => true],
        );
    }
}
