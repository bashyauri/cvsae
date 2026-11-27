<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_account_id' => fake()->unique()->numberBetween(1000, 999999),
            'matric_no' => fake()->unique()->bothify('CVSAE/########'),
            'password' => Hash::make(fake()->numerify('###########')),
            'password_is_phone_default' => true,
        ];
    }
}
