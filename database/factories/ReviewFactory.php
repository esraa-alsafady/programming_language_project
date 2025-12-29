<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            'comment' => $this->faker->text(),
            'rate' => $this->faker->numberBetween(1,5),
            'user_id' => null,       // MUST be passed
            'apartment_id' => null,  // MUST be passed
        ];
    }
}
