<?php

namespace App\Http\Resources;

use App\Models\Apartment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $days = Carbon::parse($request->start_date)
            ->diffInDays($request->end_date);
        $price = Apartment::findOrFail($request->apartment_id)->price_per_day;
        return [
            'user_id' => auth()->id(),
            'apartment_id' => $request->apartment_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_cost' => $days * $price,
            'status' => 'PENDING',
        ];
    }
}
