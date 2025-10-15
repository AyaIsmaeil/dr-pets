<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $role = $request->input('role');

        $baseRules = [
            'role' => ['required', Rule::in(['patient','doctor','pharmacist','care_provider','delivery','admin'])],
            'full_name' => ['required','string','max:255'],
            'email' => ['required','email','max:255','unique:users,email'],
            'phone' => ['required','string','max:50','unique:users,phone'],
            'password' => ['required','string','min:8','confirmed'],
            'photo' => ['nullable','string'],
        ];

        $roleRules = [];
        switch ($role) {
            case 'patient':
                $roleRules = [
                    'birth_date' => ['required','integer','between:1,200'],
                    'gender' => ['required', Rule::in(['male','female'])],
                    'address' => ['required','string','max:500'],
                    'latitude' => ['required','numeric','between:-90,90'],
                    'longitude' => ['required','numeric','between:-180,180'],
                ];
                break;
            case 'doctor':
                $roleRules = [
                    'specialization' => ['required','string','max:255'],
                    'gender' => ['required', Rule::in(['male','female'])],
                    'working_hours' => ['required','string','max:100'],
                    'consultation_fee' => ['required','numeric','min:0'],
                    'bank_account' => ['required','string','max:255'],
                    'certificate_file_id' => ['required','integer'],
                ];
                break;
            case 'pharmacist':
                $roleRules = [
                    'pharmacy_name' => ['required','string','max:255'],
                    'cr_number' => ['required','string','max:100'],
                    'license_file_id' => ['required','string','max:255'],
                    'address' => ['required','string','max:500'],
                    'latitude' => ['required','numeric','between:-90,90'],
                    'longitude' => ['required','numeric','between:-180,180'],
                    'bank_account' => ['required','string','max:255'],
                ];
                break;
            case 'care_provider':
                $roleRules = [
                    'type' => ['required', Rule::in(['nurse','physio'])],
                    'certificate_file_id' => ['required','integer'],
                    'service_cost' => ['required','numeric','min:0'],
                    'bank_account' => ['required','string','max:255'],
                ];
                break;
            case 'delivery':
                $roleRules = [
                    'vehicle_type' => ['required','string','max:100'],
                    'plate_number' => ['required','string','max:100'],
                    'bank_account' => ['required','string','max:255'],
                ];
                break;
            case 'admin':
                $roleRules = [];
                break;
        }

        $validated = $request->validate(array_merge($baseRules, $roleRules));

        $user = \DB::transaction(function () use ($validated) {
            $user = new User();
            $user->full_name = $validated['full_name'];
            $user->name = $validated['full_name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'];
            $user->password = Hash::make($validated['password']);
            $user->role = $validated['role'];
            $user->photo = $validated['photo'] ?? null;
            $user->save();

            switch ($user->role) {
                case 'patient':
                    \DB::table('patients')->insert([
                        'user_id' => $user->id,
                        'birth_date' => $validated['birth_date'],
                        'gender' => $validated['gender'],
                        'address' => $validated['address'],
                        'latitude' => $validated['latitude'],
                        'longitude' => $validated['longitude'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    break;
                case 'doctor':
                    \DB::table('doctors')->insert([
                        'user_id' => $user->id,
                        'specialization' => $validated['specialization'],
                        'gender' => $validated['gender'],
                        'working_hours' => $validated['working_hours'],
                        'consultation_fee' => $validated['consultation_fee'],
                        'bank_account' => $validated['bank_account'],
                        'certificate_file_id' => $validated['certificate_file_id'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    break;
                case 'pharmacist':
                    \DB::table('pharmacists')->insert([
                        'user_id' => $user->id,
                        'pharmacy_name' => $validated['pharmacy_name'],
                        'cr_number' => $validated['cr_number'],
                        'license_file_id' => $validated['license_file_id'],
                        'address' => $validated['address'],
                        'latitude' => $validated['latitude'],
                        'longitude' => $validated['longitude'],
                        'bank_account' => $validated['bank_account'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    break;
                case 'care_provider':
                    \DB::table('care_providers')->insert([
                        'user_id' => $user->id,
                        'type' => $validated['type'],
                        'certificate_file_id' => $validated['certificate_file_id'],
                        'service_cost' => $validated['service_cost'],
                        'bank_account' => $validated['bank_account'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    break;
                case 'delivery':
                    \DB::table('deliveries')->insert([
                        'user_id' => $user->id,
                        'vehicle_type' => $validated['vehicle_type'],
                        'plate_number' => $validated['plate_number'],
                        'bank_account' => $validated['bank_account'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    break;
            }

            return $user;
        });

        // Send verification email
        $user->sendEmailVerificationNotification();

        return response()->json([
            'status' => 'created',
            'message' => 'Account created successfully. Verification email sent.',
        ], 200);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email_or_phone' => ['required','string'],
            'password' => ['required','string'],
        ]);

        $loginField = filter_var($credentials['email_or_phone'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($loginField, $credentials['email_or_phone'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email_or_phone' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 60 * 60, // 1 hour nominal; Sanctum doesn't expire by default
            'user' => [
                'id' => $user->id,
                'role' => $user->role,
                'full_name' => $user->full_name,
                'email_verified' => ! is_null($user->email_verified_at),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logged out successfully',
        ]);
    }

    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403);
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->away(url('/'));
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->away(url('/'));
    }

    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.']);
    }
}
