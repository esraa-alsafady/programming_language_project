<?php

namespace Database\Factories;

use App\Models\Apartment;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApartmentFactory extends Factory
{
    protected $model = Apartment::class;

    public function definition(): array
    {
        return [
            'name'=> $this->faker->name(),
            'governorate' => $this->faker->state(),
            'city' => $this->faker->city(),
            'rooms' => $this->faker->numberBetween(1,10),
            'beds' => $this->faker->numberBetween(1,5),
            'rating' => $this->faker->randomFloat(1,0,5),
            'price_per_day' => $this->faker->randomFloat(2,20,500),
            'description' => $this->faker->paragraph(),
            'user_id' => null, // MUST be passed by seeder
        ];
    }
}
