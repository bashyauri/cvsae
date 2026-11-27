<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\CvsaeApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CvsaeApplication>
 */
class CvsaeApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_reference' => 'CVSAE/'.fake()->unique()->bothify('########'),
            'academic_session_id' => AcademicSession::factory(),
            'registration_account_id' => fake()->unique()->numberBetween(1000, 9999999),
            'matric_no' => fake()->unique()->bothify('WUF/########'),
            'application_type' => 'nd_hnd_nce',
            'surname' => fake()->lastName(),
            'other_names' => fake()->firstName().' '.fake()->lastName(),
            'phone_number' => fake()->numerify('0##########'),
            'student_programme' => 'regular',
            'status' => 'draft',
        ];
    }
}
