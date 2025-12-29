<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Image;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1️⃣ Admin user
        $admin = User::factory()->create([
            'first_name' => 'Admin',
            'last_name' => 'User',
            'phone' => '1234567890',
            'status' => 'confirmed',
            'password' => '1234567890',
            'is_admin' => true
        ]);
        $pending_user =  User::factory()->create([
            'first_name' => 'pending',
            'last_name' => 'User',
            'phone' => '0987654321',
            'status' => 'pending',
            'password' => '1234567890',
            'is_admin' => false
        ]);
        $rejected_user =  User::factory()->create([
            'first_name' => 'rejected',
            'last_name' => 'User',
            'phone' => '1234512345',
            'status' => 'rejected',
            'password' => '1234567890',
            'is_admin' => false
        ]);

        // 2️⃣ Normal users
        $users = User::factory()->count(10)->create();

        // 3️⃣ Apartments for each user
        foreach ($users as $user) {
            $apartments = Apartment::factory()
                ->count(rand(1,3))
                ->create(['user_id' => $user->id]);

            foreach ($apartments as $apartment) {
                // Images
                Image::factory()->count(rand(1,5))->create(['apartment_id' => $apartment->id]);

                // Reviews
                Review::factory()->count(rand(0,5))->create([
                    'apartment_id' => $apartment->id,
                    'user_id' => $users->random()->id,
                ]);
                
                // Bookings
                $bookings = Booking::factory()->count(rand(0,3))->create([
                    'apartment_id' => $apartment->id,
                    'user_id' => $users->random()->id,
                ]);
                foreach ($bookings as $booking) {
                    if($booking->status === 'EDIT_REQUESTED')
                    {
                        $booking->edit_start_date = Carbon::parse($booking->start_date)->addDays(2);
                        $booking->edit_end_date = Carbon::parse($booking->start_date)->addDays(2);
                        $booking->save();
                    }
                }

                // Favorites
                $apartment->favoritedBy()->attach($users->random(rand(0,5))->pluck('id'));
            }
        }
    }
}
