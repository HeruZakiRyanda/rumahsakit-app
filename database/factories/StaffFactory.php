<?php

namespace Database\Factories;

use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $detik = fake()->numberBetween(8 * 60 * 60, 19 * 60 * 60);

        return [
            //
            'no_staff' => fake()->unique()->bothify('112#######'),
            'nama' => fake()->name(),
            'posisi' => 'Dokter',
            'no_hp' => fake()->unique()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'hari' => fake()->randomElement(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']),
            'jam' => sprintf(
                '%02d:%02d:%02d',
                intdiv($detik, 3600),
                intdiv($detik % 3600, 60),
                $detik % 60
            ),

        ];
    }
}
