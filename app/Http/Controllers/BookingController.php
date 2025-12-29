<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LaravelIdea\Helper\App\Models\_IH_Booking_C;
use LaravelIdea\Helper\App\Models\_IH_User_C;

class BookingController extends Controller
{
    /**
     * Anyone is able to call this method
     * called inline to make sure the apartment is not reserved when storing
     * @param $apartmentId
     * @param $startDate
     * @param $endDate
     * @return bool
     */
    public function isApartmentAvailable($apartmentId, $startDate, $endDate,$booking_id = null)
{
    return !Booking::where('apartment_id', $apartmentId)
        ->whereNot('bookings.id',$booking_id)
//        ->whereIn('status', ['PENDING','APPROVED','FINISHED'])
        ->whereIn('status', ['APPROVED','CANCEL_REQUESTED','EDIT_REQUESTED'])
        ->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
                ->orWhereBetween('end_date', [$startDate, $endDate])
                ->orWhere(function ($q) use ($startDate, $endDate) {
                    $q->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $endDate);
                });
        })
        ->exists();
}

    /**
     * Anyone is able to call this method
     * called from frontend to "ignore" "remove" the days that are booked
     * @param $apartmentId
     * @return Booking[]|_IH_Booking_C
     */
    public function apartmentAvailability($id)
    {
        return Booking::where('apartment_id', $id)
            ->whereIn('status', ['APPROVED','CANCEL_REQUESTED','EDIT_REQUESTED'])
            ->get(['start_date', 'end_date']);
    }
    public function store(StoreBookingRequest $request)
    {
        $user_id = auth()->user()->id;
        $validated = $request->validated();
        if (! $this->isApartmentAvailable(
            $validated['apartment_id'],
            $validated['start_date'],
            $validated['end_date']
        )) {
            return response()->json(['message' => 'Apartment not available'], 422);
        }
        $apartment = Apartment::find($validated['apartment_id']);
        $total_cost = (date_diff(Carbon::parse($validated['start_date']), Carbon::parse($validated['end_date']))->days + 1) * $apartment->price_per_day;
        $validated['user_id'] = $user_id;
        $validated['total_cost'] = $total_cost;
        $booking = Booking::create($validated);

        return response()->json(
            new BookingResource($booking),
            201);
    }
    public function show(Booking $booking){
        abort_if($booking->user_id != auth()->id(), 403 ,"UNAUTHORIZED");
        return response()->json([
            'booking' => $booking,
            'code' => 201,
            'message' => 'booking showed successfully'
        ]);
    }
    /**
     * show User Bookings
     * called by only the user himself
     * @return Booking[]|User[]|Collection|_IH_Booking_C|_IH_User_C
     */
    public function myBookings()
    {
        return auth()->user()
            ->bookings()
//            ->whereIn('status', ['PENDING','APPROVED','FINISHED'])
            ->with('apartment')
            ->orderByDesc('created_at')
            ->get();
    }
    public function myBookingsFiltered(Request $request)
    {
        $validated = $request->validate([
            'status' => ['required','in:PENDING,REJECTED,APPROVED,CANCELED,FINISHED,CANCEL_REQUESTED,EDIT_REQUESTED'],
        ]);
        $status = $validated['status'];
        return auth()->user()
            ->bookings()->where('status', $status)
            ->with('apartment')
            ->orderByDesc('created_at')
            ->get();
    }
    public function canceledBookings()
    {
        return auth()->user()
            ->bookings()->whereIn('status', ['CANCELLED'])
            ->with('apartment')
            ->orderByDesc('created_at')
            ->get();
    }
    public function currentBookings()
    {
        return auth()->user()
            ->bookings()->whereIn('status', ['PENDING','APPROVED'])
            ->with('apartment')
            ->orderByDesc('created_at')
            ->get();
    }


    /**
     * Update booking
     * called by the user himself who did the booking
     * needs approval from the owner of the apartment
     * @param Request $request
     * @param Booking $booking
     * @return JsonResponse
     */
    public function update(Request $request, Booking $booking)
    {
        $validated = $request->validate([
           'start_date'=>'required|date|after_or_equal:today',
           'end_date'=>'required|date|after_or_equal::start_date',
        ]);
        abort_if($booking->user_id !== auth()->id(), 403,'Forbidden');
        //TODO fix allow user to move choose the same day he chose before
        abort_if(!$this->isApartmentAvailable($booking->apartment_id,$validated['start_date'],$validated['end_date'],$booking->id), 422,'the apartment is not available in this period');
        $booking->update([
            'edit_start_date' => $request->start_date,
            'edit_end_date' => $request->end_date,
            'status' => 'EDIT_REQUESTED',
        ]);
        return response()->json(['message' => 'Booking updated, waiting approval']);
    }

    /**
     * Cancel a booking
     * called by the user who did the booking
     * needs approval form the owner of hte apartment
     * @param Booking $booking
     * @return JsonResponse
     */
    public function requestCancel(Booking $booking)
    {
        abort_if($booking->user_id !== auth()->id(), 403,'unAuthorized');
        $booking->update([
            'status' => 'CANCEL_REQUESTED'
        ]);
        return response()->json(['message' => 'Cancel request sent']);
    }

    /**
     * owner approve a booking which is in pending status
     * only owner of the apartment can do that
     * @param Booking $booking
     * @return void
     */
    public function approveBooking(Booking $booking)
    {
        $apartment = Apartment::findOrFail($booking->apartment_id);
        abort_if($booking->status !== 'PENDING', 403,'booking is not pending');
        abort_if($apartment->user_id !== auth()->user()->id, 403,"The user is not the owner of the apartment");
        abort_if($booking->user->balance<$booking->total_cost, 403,"The client doesn't have enough money");
        $booking->user->balance -= $booking->total_cost;
        $booking->apartment->user->balance += $booking->total_cost;
        $booking->save();
        $booking->update(['status' => 'APPROVED']);
    }

    /**
     * owner approve canceling a booking
     * only owner
     * @param Booking $booking
     * @return void
     */
    public function approveCancel(Booking $booking)
    {
        abort_if($booking->apartment->user_id !== auth()->id(), 403,'unAuthorized');
        abort_if($booking->status !== 'CANCEL_REQUESTED', 403,'booking is not cancel requested');
        $loss = 0.8;
        abort_if($booking->apartment->user->balance < $booking->total_cost*$loss, 403,"owner doesn't have enough money to pay back");
        $booking->user->balance += $booking->total_cost*$loss;
        $booking->apartment->user->balance -= $booking->total_cost*$loss;
        $booking->save();
        $booking->update(['status' => 'CANCELED']);
    }

    /**
     * owner approve edit
     * only owner
     * @param Booking $booking
     * @return void
     */
    public function approveEdit(Booking $booking)
    {
        abort_if($booking->apartment->user_id !== auth()->id(), 403,'unAuthorized');
        abort_if($booking->status !== 'EDIT_REQUESTED', 403);
        $booking->start_date = $booking->edit_start_date;
        $booking->end_date = $booking->edit_end_date;
        $booking->edit_start_date = null;
        $booking->edit_end_date = null;
        $total_cost = (date_diff(Carbon::parse($booking->start_date), Carbon::parse($booking->end_date))->days + 1) * $booking->apartment->price_per_day;
        $booking->total_cost = $total_cost;
        $booking->save();
        $booking->update(['status' => 'APPROVED']);
    }
}
