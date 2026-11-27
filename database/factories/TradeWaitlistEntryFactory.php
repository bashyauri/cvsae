<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\CvsaeApplication;
use App\Models\Trade;
use App\Models\TradeWaitlistEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradeWaitlistEntry>
 */
class TradeWaitlistEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cvsae_application_id' => CvsaeApplication::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'trade_id' => Trade::factory(),
            'status' => 'waiting',
            'waitlisted_at' => now(),
        ];
    }
}
