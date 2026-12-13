<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Traits\ApiErrorResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContactController extends Controller
{
    use ApiErrorResponses;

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
                'pet_type.in' => 'Pet type must be either cat or dog.',
                'message.required' => 'Please write a short message so our team can help.',
                'message.min' => 'Your message must be at least 5 characters long.',
                'message.max' => 'Your message cannot exceed 2000 characters.',
            ]
        );

        try {
            $authUser = $request->user('sanctum');
            $referenceCode = 'WAY-CARE-'.strtoupper(Str::random(6));
            while (ContactMessage::where('reference_code', $referenceCode)->exists()) {
                $referenceCode = 'WAY-CARE-'.strtoupper(Str::random(6));
            }

            $inquiry = ContactMessage::create([
                'user_id' => $authUser?->id,
                'reference_code' => $referenceCode,
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'pet_name' => isset($validated['pet_name']) && trim($validated['pet_name']) !== ''
                    ? trim($validated['pet_name'])
                    : null,
                'pet_type' => $validated['pet_type'] ?? 'cat',
                'topic' => isset($validated['topic']) && trim($validated['topic']) !== ''
                    ? trim($validated['topic'])
                    : 'Custom Meal Plan',
                'message' => trim($validated['message']),
                'status' => 'received',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Your message has been sent to our Pet Parent Care team.',
                'inquiry' => $inquiry,
            ], 201);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'saving contact inquiry',
                'Unable to send your message right now. Please try again in a moment.'
            );
        }
    }

    /**
     * List recent support inquiries for the currently signed-in Pet Parent.
     */
    public function myInquiries(Request $request): JsonResponse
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

            $inquiries = ContactMessage::query()
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhere('email', $user->email);
                })
                ->latest()
                ->take(10)
                ->get();

            return response()->json([
                'success' => true,
                'inquiries' => $inquiries,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching user support inquiries',
                'Unable to load your support messages right now.'
            );
        }
    }
}
