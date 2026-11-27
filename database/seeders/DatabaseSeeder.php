<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            CvsaePermissionsSeeder::class,
            AcademicSessionSeeder::class,
            TradeSeeder::class,
            TradeCapacitySeeder::class,
            TradeGroupSeeder::class,
        ]);
    }
}
