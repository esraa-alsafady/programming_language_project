<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'phone' => $this->faker->numerify(str_repeat('#', $this->faker->numberBetween(8, 15))),
            'birthday' => $this->faker->date(),
            'image' => 'https://picsum.photos/640/480?random=' . $this->faker->numberBetween(1,10000),
            'id_image' => 'https://picsum.photos/640/480?random=' . $this->faker->numberBetween(1,10000),
            'balance' => $this->faker->randomFloat(2, 0, 1000) + 1000,
            'password' => '1234567890',
            'status' =>'confirmed'
        ];
    }
}
