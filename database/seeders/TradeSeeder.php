<?php

namespace Database\Seeders;

use App\Models\Trade;
use Illuminate\Database\Seeder;

class TradeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Fish farming',
            'Bakery',
            'Water production',
            'Tailoring',
            'Computer repairs',
            'Hair dressing',
            'Barbing',
            'Cosmetics',
        ] as $name) {
            Trade::query()->updateOrCreate(
                ['name' => $name],
                ['slug' => str($name)->slug()->toString(), 'is_active' => true],
            );
        }
    }
}
