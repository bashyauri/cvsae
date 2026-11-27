<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Trade;
use App\Models\TradeCapacity;
use Illuminate\Database\Seeder;

class TradeCapacitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $session = AcademicSession::query()->where('name', '2026/2027')->firstOrFail();

        Trade::query()->each(function (Trade $trade) use ($session): void {
            TradeCapacity::query()->firstOrCreate([
                'academic_session_id' => $session->id,
                'trade_id' => $trade->id,
            ], ['capacity' => 200]);
        });
    }
}
