<?php

namespace App\Http\Controllers\Api\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class RegisterController extends Controller
{
    public function register(Request $request){
        $request->validate([
            'first_name' => 'required|string|min:3',
            'last_name' => 'required|string',
            'email' => 'required|string|email|unique:users',
            'phone' => 'required|string',
            'password' => 'required|string|min:8',
            'gender' => 'required|in:male,female',
            'role' => 'required'
        ]);

        $user = $this->createUser($request->all());
        $this->selectRole($request,$user);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user
        ]);
    
    }
    private function selectRole(Request $request, User $user){
        if($user->role === 'customer'){
            $this->createCustomer($request,$user);
        }elseif($user->role === 'service_provider' || $user->role === 'veterinarian'){
            $this->createServiceProvider($request,$user);
        }
    }
    private function createUser(array $data)
    {
        return User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => bcrypt($data['password']),    
            'gender' => $data['gender'],    
            'role' => $data['role'],    
        ]);
    }
    private function createCustomer(Request $request,User $user)
    {
        if($user->role === 'customer'){
            $user->customer()->create([
                'user_id' => $user->id,
                'number_of_pets' => 0,
            ]);
        }
    }
    private function createServiceProvider(Request $request,User $user)
    {
        if($user->role === 'service_provider' || $user->role === 'veterinarian'){
            $user->service_provider()->create([
                'user_id' => $user->id,
                'category_id' => $request->category_id,
                'number_of_services' => 0,
                'number_of_products' => 0,
            ]);
        }
    }
    

}
