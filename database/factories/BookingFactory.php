<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('-1 month','+1 month');
        $end = (clone $start)->modify('+' . $this->faker->numberBetween(1,14) . ' days');
        return [
            'status' => $this->faker->randomElement(['PENDING','REJECTED','APPROVED','CANCELED','FINISHED','CANCEL_REQUESTED','EDIT_REQUESTED']),
            'start_date' => $start,
            'end_date' => $end,
            'total_cost' => $this->faker->randomFloat(2,50,2000),
            'rate' => $this->faker->randomFloat(1,0,5),
            'user_id' => null,       // MUST be passed
            'apartment_id' => null,  // MUST be passed
        ];
    }
}
