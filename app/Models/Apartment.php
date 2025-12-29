<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Apartment extends Model
{
    use HasFactory;
    //
    /**
     * @var \Illuminate\Support\HigherOrderCollectionProxy|mixed
     */
//    public mixed $price_per_day;
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function images()
    {
        return $this->hasMany(Image::class);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['city'] ?? null, function ($q, $city) {
                $q->where('city', $city);
            })
            ->when($filters['governorate'] ?? null, function ($q, $governorate) {
                $q->where('governorate', $governorate);
            })
            ->when($filters['min_price'] ?? null, function ($q, $min) {
                $q->where('price_per_day', '>=', $min);
            })
            ->when($filters['max_price'] ?? null, function ($q, $max) {
                $q->where('price_per_day', '<=', $max);
            })
            ->when($filters['rooms'] ?? null, function ($q, $rooms) {
                $q->where('rooms', $rooms);
            })
            ->when($filters['beds'] ?? null, function ($q, $beds) {
                $q->where('beds', $beds);
            });
    }
}
