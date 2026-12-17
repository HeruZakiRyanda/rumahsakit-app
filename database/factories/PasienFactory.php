<?php

namespace Database\Factories;

use App\Models\Model;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Model>
 */
class PasienFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            //
            'nama'=> fake()->name(),
            'tgl_lahir' => fake()->date(),
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'no_hp' => fake()->unique()->phoneNumber(),
            'alamat' => fake()->address(),
            'staff_id' => Staff::query()->inRandomOrder()->value('id'),
        ];
    }
}
