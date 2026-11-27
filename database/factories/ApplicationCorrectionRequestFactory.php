<?php

namespace Database\Factories;

use App\Models\ApplicationCorrectionRequest;
use App\Models\CvsaeApplication;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationCorrectionRequest>
 */
class ApplicationCorrectionRequestFactory extends Factory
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
            'student_id' => Student::factory(),
            'requested_correction' => fake()->sentence(),
            'status' => 'pending',
            'submitted_at' => now(),
        ];
    }
}
