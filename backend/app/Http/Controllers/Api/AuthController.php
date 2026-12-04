<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Register a new Pet Parent account and return a Sanctum API token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
                'pet_name' => ['nullable', 'string', 'max:120'],
                'pet_type' => ['nullable', 'string', 'in:cat,dog'],
            ],
            [
                'name.required' => 'Please enter your name.',
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address.',
                'email.unique' => 'An account with this email address already exists. Please sign in instead.',
                'password.required' => 'Please create a password.',
                'password.min' => 'Your password must be at least 8 characters long.',
            ]
        );

        try {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'pet_name' => isset($validated['pet_name']) ? trim($validated['pet_name']) : null,
                'pet_type' => $validated['pet_type'] ?? 'cat',
            ]);

            $token = $user->createToken('wayora-auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Account created successfully.',
                'user' => $user,
                'token' => $token,
            ], 201);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to register user due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to create your account right now. Please try again in a moment.',
            ], 500);
        }
    }

    /**
     * Authenticate an existing Pet Parent and issue a Sanctum API token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ],
            [
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address.',
                'password.required' => 'Please enter your password.',
            ]
        );

        try {
            $user = User::where('email', strtolower(trim($validated['email'])))->first();

            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'message' => 'Invalid email or password. Please check your credentials.',
                ], 401);
            }

            $token = $user->createToken('wayora-auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Signed in successfully.',
                'user' => $user,
                'token' => $token,
            ]);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to sign in user due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to sign in right now. Please try again in a moment.',
            ], 500);
        }
    }

    /**
     * Return the currently authenticated Pet Parent profile.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    /**
     * Revoke the current access token and sign out.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }
}
