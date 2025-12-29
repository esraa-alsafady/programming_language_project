<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\StoreApartmentRequest;
use App\Http\Requests\UpdateApartmentRequest;
use App\Models\Apartment;
use Illuminate\Support\Facades\Storage;

class ApartmentController extends Controller
{
    //

    // تخزين شقة 
    public function store(StoreApartmentRequest $request)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $validatedData = $request->validated();
        $validatedData['user_id'] = $user_id;
        $apartment = Apartment::create($validatedData);
        if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
            $path = $image->store('apartments', 'public');
            $apartment->images()->create([
                'image' => $path
            ]);
        }
    }
    else {
        return response()->json(['message' => 'No images provided'], 400);
    }
    return response()->json(['apartment'=>$apartment], 200);
    }

    //تحديث شقة
    public function update(UpdateApartmentRequest $request, int $id) {
        $user = Auth::user();
        $user_id = $user->id;
        $apartment = Apartment::with('images')->findOrFail($id);
        if ($user_id != $apartment->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $apartment->update($request->validated());
        if ($request->filled('deleted_images')) {
            $imagesToDelete = $apartment->images()
                ->whereIn('id', $request->deleted_images)
                ->get();
            foreach ($imagesToDelete as $image) {
                Storage::disk('public')->delete($image->image);
                $image->delete();
            }
        }
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('apartments', 'public');

                $apartment->images()->create([
                    'image' => $path,
                ]);
            }
        }
        return response()->json([
            'apartment' => $apartment->load('images')
        ], 200);
    }

    // حذف شقة
    public function destroy(int $id)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $apartment = Apartment::findOrFail($id);
        if ($user_id != $apartment->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $apartment->delete();
        return response()->json(['message' => 'The apartment deleted'], 204);
    }
    public function index()
    {
        $apartments = Apartment::all();
        return response()->json(['apartment'=>$apartments], 200);
    }
     public function userApartments()
    {
        $user = Auth::user();
        $apartments = $user->apartments()->with('images')->get();
        return response()->json(['apartment'=>$apartments], 200);
    }

    // عرض شقة معينة بكامل تفاصيلها
    public function show(int $id)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $apartment = Apartment::with('images')->findOrFail($id);
        if ($user_id != $apartment->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json(['apartment'=>$apartment], 200);
    }
    ///////////////////////////////////////////////////////////
    
    // عرض جميع الشقق الموجودة 
    public function indexForTenant()
    {
        $apartments = Apartment::with('images')->get();
        return response()->json(['apartments'=>$apartments], 200);
    }

    // عرض شقة معينة (للمستاجر )
    public function showForTenant(int $id)
    {
        $apartment = Apartment::with('images')->findOrFail($id);
        return response()->json(['apartment'=>$apartment], 200);
    }

    // اضافة وازالة من المفضلة
     public function toggleFavorite(Request $request, $apartmentId)
    {
        $user = Auth::user();
        $apartment = Apartment::findOrFail($apartmentId);
        $result = $user->favorites()->toggle($apartment->id);
        if (!empty($result['attached'])) {
            return response()->json([
                'message' => 'Added to favorites'
            ], 200);
        }
        return response()->json([
            'message' => 'Removed from favorites'
        ], 200);
    }

    // عرض كلشي مفضلة
    public function getFavorites()
    {
        $user = Auth::user();
        return response()->json(['Favorites' => $user->favorites], 200);
    }

    // فلترة الشقق حسب المواصفات
    public function filteringApartment(Request $request)
    {
        $apartments = Apartment::filter($request->only([
            'city',
            'governorate',
            'min_price',
            'max_price',
            'rooms',
            'beds',
        ]))->get();

        return response()->json(['apartments'=>$apartments],200);
    }

}
