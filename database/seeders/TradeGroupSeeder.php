<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Trade;
use App\Models\TradeGroup;
use Illuminate\Database\Seeder;

class TradeGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $session = AcademicSession::query()->where('name', '2026/2027')->firstOrFail();
        $groups = [
            ['A', 'Monday', 'morning'], ['B', 'Tuesday', 'morning'],
            ['C', 'Wednesday', 'morning'], ['D', 'Thursday', 'morning'],
            ['E', 'Friday', 'morning'], ['F', 'Monday', 'evening'],
            ['G', 'Tuesday', 'evening'], ['H', 'Wednesday', 'evening'],
            ['I', 'Thursday', 'evening'], ['J', 'Friday', 'evening'],
        ];

        Trade::query()->each(function (Trade $trade) use ($session, $groups): void {
            foreach ($groups as [$code, $day, $period]) {
                TradeGroup::query()->updateOrCreate([
                    'academic_session_id' => $session->id,
                    'trade_id' => $trade->id,
                    'code' => $code,
                ], ['day_of_week' => $day, 'period' => $period, 'capacity' => 20]);
            }
        });
    }
}
