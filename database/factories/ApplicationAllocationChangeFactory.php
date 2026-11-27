<?php

namespace Database\Factories;

use App\Models\ApplicationAllocationChange;
use App\Models\CvsaeApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationAllocationChange>
 */
class ApplicationAllocationChangeFactory extends Factory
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
            'change_type' => 'automatic',
            'reason' => null,
        ];
    }
}
