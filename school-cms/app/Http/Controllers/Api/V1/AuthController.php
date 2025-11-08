<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseController
{
    public function googleCallback(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        try {
            // Verify Google token
            $googleUser = Socialite::driver('google')->userFromToken($request->token);
            
            if (!$googleUser) {
                throw ValidationException::withMessages([
                    'token' => ['Invalid Google token'],
                ]);
            }

            // Find or create user
            $user = User::where('google_id', $googleUser->id)
                ->orWhere('email', $googleUser->email)
                ->first();

            if (!$user) {
                // Create new user
                $user = User::create([
                    'name_dv' => $googleUser->name,
                    'name_en' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'status' => 'active',
                ]);
            } elseif (!$user->google_id) {
                // Link existing user to Google
                $user->update(['google_id' => $googleUser->id]);
            }

            if ($user->status !== 'active') {
                throw ValidationException::withMessages([
                    'user' => ['User account is inactive'],
                ]);
            }

            // Create API token
            $token = $user->createToken('api-token')->plainTextToken;

            return $this->successResponse([
                'token' => $token,
                'expires_in' => config('sanctum.expiration') * 60,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name'),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                ]
            ]);

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Invalid Google credentials',
                config('app.debug') ? [$e->getMessage()] : null,
                401,
                'INVALID_CREDENTIALS'
            );
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Successfully logged out');
    }

    public function user(Request $request)
    {
        $user = $request->user();

        return $this->resourceResponse(
            $user,
            'User details retrieved successfully'
        );
    }
}