<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiErrorResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiErrorResponses;

    /**
     * Register a new Pet Parent account and return a Sanctum API token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'max:128'],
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
                'password.max' => 'Your password may not be longer than 128 characters.',
                'pet_type.in' => 'Pet type must be either cat or dog.',
            ]
        );

        try {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'pet_name' => isset($validated['pet_name']) && trim($validated['pet_name']) !== ''
                    ? trim($validated['pet_name'])
                    : null,
                'pet_type' => $validated['pet_type'] ?? 'cat',
            ]);

            $token = $user->createToken('wayora-auth-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Account created successfully.',
                'user' => $user,
                'token' => $token,
            ], 201);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'user registration',
                'Unable to create your account right now. Please try again in a moment.'
            );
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
                'password' => ['required', 'string', 'max:128'],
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
                return $this->errorResponse(
                    'Invalid email or password. Please check your credentials.',
                    401,
                    'INVALID_CREDENTIALS'
                );
            }

            $token = $user->createToken('wayora-auth-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Signed in successfully.',
                'user' => $user,
                'token' => $token,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'user login',
                'Unable to sign in right now. Please try again in a moment.'
            );
        }
    }

    /**
     * Return the currently authenticated Pet Parent profile.
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! $user) {
                return $this->errorResponse(
                    'Session expired or unauthorized. Please sign in again.',
                    401,
                    'UNAUTHENTICATED'
                );
            }

            return response()->json([
                'success' => true,
                'user' => $user,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching authenticated user',
                'Unable to load your profile right now.'
            );
        }
    }

    /**
     * Revoke the current access token and sign out.
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! $user) {
                return $this->errorResponse(
                    'Session expired or unauthorized. Please sign in again.',
                    401,
                    'UNAUTHENTICATED'
                );
            }

            $user->currentAccessToken()?->delete();

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully.',
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'user logout',
                'Unable to complete sign out right now. Please try again.'
            );
        }
    }
}
