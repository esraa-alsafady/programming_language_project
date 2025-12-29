<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    //

    function register(StoreUserRequest $request)
    {
       $validatedData = $request->validated();
        if ($request->hasFile('image')) {
            $image = $request->file('image')->store('users/profiles','public');
            $validatedData['image'] = $image;
        }

        if ($request->hasFile('id_image')) {
            $image = $request->file('id_image')->store('users/identities','public');
            $validatedData['id_image'] = $image;
        }

        $validatedData['password'] =Hash::make($request->password);
        $user = User::create($validatedData);
        return response()->json(['message'=>'User Registered Successfully', $user], 201);
    }


    function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|',
            'password' => 'required|string|min:8'
        ]);
        $user = User::where('phone', $request->phone)->first();
        if(!isset($user)){
            return response()->json(['message'=>'Phone Number Not Found'], 404);
        }
        if ($user->status === 'pending') {
            return response()->json(['message'=>'the admin didn\'t accept you yet, please try again later'],404);
        }
        if ($user->status === 'rejected') {
            return response()->json(['message'=>'your account has rejected'],404);
        }
        if (!Auth::attempt($request->only('phone', 'password'))) {
            return response()->json(['message' => 'invalid data'], 401);
        }
        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json(['message' => 'Login Successfully', 'user' => $user, 'token' => $token], 200);
    }

    function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout Successfully'], 200);
    }

    // عرض المستخدمين الاخرين
    function showOtherUsers(){
        $users = User::where('id', '!=', Auth::id())
            ->where('is_admin', false)
            ->get();
        return UserResource::collection($users);
    }

    // عرض جميع المستخدمين
    function index() {
        abort_if(Auth::user()->is_admin == false, 403,'Forbidden');
        $users = User::all();
        return response()->json(['users'=>$users],200);
    }

    // حذف حسابي
    function deleteMyAccount() {
        $user = Auth::user();
        abort_if($user->is_admin == true, 403,'admin cannot delete his account');
        $user->delete();
        return response()->json(['message'=>'your account have been deleted'],204);
    }

    // حذف حساب مستخدم
    function destroy(int $id) {
        abort_if(Auth::user()->is_admin == false || Auth::user()->id == $id, 403,'Forbidden');
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json(['message'=>'The user has been deleted'],204);
    }

    // قبول المستخدم في التطبيق من قبل الادمن
    function acceptUser(Request $request, int $id) {
        $validated = $request->validate([
           'Accept' => 'required|boolean',
        ]);
        abort_if(Auth::user()->is_admin == false, 403, 'Forbidden');
        $user = User::findOrFail($id);
        if ($validated['Accept']) {
            $user->update([
                'status'=>'confirmed'
            ]);
            return response()->json(['message'=>'the user accepted', 'user' => $user],200);
        }
        else {
            $user->update([
                'status'=>'rejected'
            ]);
            return response()->json(['message'=>'the user rejected'],200);
        }
    }

    // تعبئة رصيد للمستخدمين
    function increaseBalance(Request $request, int $id) {
        $validated = $request->validate([
            'amount' => 'required|decimal:0,5'
        ]);
        $user = User::findOrFail($id);
        $user->balance += $request->amount;
        $user->save();
        return response()->json(['message'=>'the balance increased.','user'=>$user]);
    }

}
