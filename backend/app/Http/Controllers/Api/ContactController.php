<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ContactController extends Controller
{
    /**
     * Store a new Pet Parent support / nutrition inquiry in MySQL.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'pet_name' => ['nullable', 'string', 'max:120'],
                'pet_type' => ['nullable', 'string', 'in:cat,dog'],
                'topic' => ['nullable', 'string', 'max:100'],
                'message' => ['required', 'string', 'min:5', 'max:2000'],
            ],
            [
                'name.required' => 'Please enter your name.',
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address.',
                'message.required' => 'Please write a short message so our team can help.',
                'message.min' => 'Your message must be at least 5 characters long.',
            ]
        );

        try {
            $authUser = $request->user('sanctum');
            $referenceCode = 'WAY-CARE-'.strtoupper(Str::random(6));

            $inquiry = ContactMessage::create([
                'user_id' => $authUser?->id,
                'reference_code' => $referenceCode,
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'pet_name' => isset($validated['pet_name']) && trim($validated['pet_name']) !== ''
                    ? trim($validated['pet_name'])
                    : null,
                'pet_type' => $validated['pet_type'] ?? 'cat',
                'topic' => $validated['topic'] ?? 'Custom Meal Plan',
                'message' => trim($validated['message']),
                'status' => 'received',
            ]);

            return response()->json([
                'message' => 'Your message has been sent to our Pet Parent Care team.',
                'inquiry' => $inquiry,
            ], 201);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to save contact message due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to send your message right now. Please try again in a moment.',
            ], 500);
        }
    }

    /**
     * List recent support inquiries for the currently signed-in Pet Parent.
     */
    public function myInquiries(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $inquiries = ContactMessage::query()
                ->where('user_id', $user->id)
                ->orWhere('email', $user->email)
                ->latest()
                ->take(10)
                ->get();

            return response()->json([
                'inquiries' => $inquiries,
            ]);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to fetch user inquiries due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to load your support messages right now.',
            ], 500);
        }
    }
}
