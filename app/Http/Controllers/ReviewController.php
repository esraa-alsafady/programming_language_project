<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReviewController extends Controller
{
    //
    // حساب التقييم للشقة
    public function ApartmentRate(int $apartment_id) {
        $apartment = Apartment::findOrFail($apartment_id);
        $average = Review::where('apartment_id', $apartment_id)->avg('rate');
        $apartment->rating = round($average ?? 0, 1);
        $apartment->save();
    }

    // انشاء تقييم/مراجعة
    public function store(StoreReviewRequest $request, int $apartment_id) {
        $user_id = Auth::user()->id;
        $validatedData = $request->validated();
        $validatedData['user_id'] = $user_id;
        $validatedData['apartment_id'] = $apartment_id;
        $canRate = Booking::where('apartment_id',$apartment_id)->where('user_id',$user_id)->first();
        if ($canRate) {
            $bookingIsOver = Carbon::parse($canRate->end_date)->lt(Carbon::today());
            if ($bookingIsOver) {
                $review  = Review::create($validatedData);
                $this->ApartmentRate($apartment_id);
                return response()->json(['message'=>'Thanks for your review','review'=>$review],201);
            }
            return response()->json(["you can't rate this apartment because your booking doesn't over"]);
        }
        return response()->json(["you can't rate this apartment because you didn't booked it"]);
    }

     // تحديث تقييم/مراجعة
    public function update(UpdateReviewRequest $request, int $id) {
        $user_id = Auth::user()->id;
        $review = Review::findOrFail($id);
        if ($user_id != $review->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $review->update($request->validated());
        $this->ApartmentRate($review->apartment_id);
        return response()->json(['message' => 'your rate has been updated','review'=>$review],200);
    }

     // حئف تقييم/مراجعة
    public function destroy(int $id) {
        $user_id = Auth::user()->id;
        $review = Review::findOrFail($id);
        if ($user_id != $review->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $review->delete();
        return response()->json(['message'=>'The review has deleted'],204);
    }

     //  عرض تقييم/مراجعة معينة
    public function show(int $id) {
        $user_id = Auth::user()->id;
        $review = Review::findOrFail($id);
        if ($user_id != $review->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json(['review'=>$review],200);
    }

    // عرض كامل المراجعات للشقة
    function allReviewsForApartment(int $apartment_id) {
        $apartment = Apartment::findOrFail($apartment_id);
        return response()->json(['reviews' => $apartment->reviews],200);
    }

}
