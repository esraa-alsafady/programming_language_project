<?php

use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('register',[UserController::class,'register']);
Route::post('login',[UserController::class,'login']);
Route::get('logout',[UserController::class,'logout'])->middleware('auth:sanctum');
Route::get('users',[UserController::class,'showOtherUsers'])->middleware('auth:sanctum');
Route::delete('account',[UserController::class,'deleteMyAccount'])->middleware('auth:sanctum');

Route::group(['middleware' => 'auth:sanctum' , 'prefix' => 'admin/users'], function () {
    Route::get('',[UserController::class,'index']);
    Route::post('/{id}',[UserController::class,'acceptUser']);
    Route::put('/{id}/balance',[UserController::class,'increaseBalance']);
    Route::delete('/{id}',[UserController::class,'destroy']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('apartment/tenant',[ApartmentController::class,'indexForTenant']);
    Route::get('apartment/tenant/{id}',[ApartmentController::class,'showForTenant'])->whereNumber('id');
    Route::get('apartment/filter',[ApartmentController::class,'filteringApartment']);
    Route::get('favorites',[ApartmentController::class,'getFavorites']);
    Route::post('toggleFavourite/{apartmentId}',[ApartmentController::class,'toggleFavorite']);
    Route::get('apartment/reviews',[ReviewController::class,'allReviewsForApartment']);
    Route::get('user/apartments',[ApartmentController::class,'userApartments']);
    Route::apiResource('review',ReviewController::class)->except(['index']);
    Route::apiResource('apartment',ApartmentController::class);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::get('booking/tenant',[BookingController::class,'myBookings']);
    Route::get('booking/tenant/canceled',[BookingController::class,'canceledBookings']);
    Route::get('booking/tenant/filtered',[BookingController::class,'myBookingsFiltered']);
    Route::get('booking/tenant/current',[BookingController::class,'currentBookings']);
    Route::get('apartment/available/{id}',[BookingController::class,'apartmentAvailability']);
    Route::post('booking/{booking}/cancel',[BookingController::class,'requestCancel']);
    Route::prefix('owner')->group(function () {
        Route::post('booking/{booking}/approve',[BookingController::class,'approveBooking']);
        Route::post('booking/{booking}/approveCancel',[BookingController::class,'approveCancel']);
        Route::post('booking/{booking}/approveEdit',[BookingController::class,'approveEdit']);
    });
    Route::apiResource('booking', BookingController::class);
});
