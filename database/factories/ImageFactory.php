<?php

namespace Database\Factories;

use App\Models\Image;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImageFactory extends Factory
{
    protected $model = Image::class;

    public function definition(): array
    {
        return [
            'image' => 'https://picsum.photos/640/480?random=' . $this->faker->numberBetween(1,10000),
            'apartment_id' => null, // MUST be passed
        ];
    }
}
