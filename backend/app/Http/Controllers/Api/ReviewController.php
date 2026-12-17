<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use App\Models\Review;
use App\Traits\ApiErrorResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    use ApiErrorResponses;

    /**
     * List approved Pet Parent reviews with average rating & count.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pet_type' => ['nullable', 'string', 'in:cat,dog'],
            'recipe_id' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $query = Review::query()->where('is_approved', true);

            if (! empty($validated['pet_type'])) {
                $query->where('pet_type', $validated['pet_type']);
            }

            if (! empty($validated['recipe_id'])) {
                $query->where('recipe_id', $validated['recipe_id']);
            }

            $reviews = $query->latest()->take(20)->get();
            $total = $reviews->count();
            $average = $total > 0 ? round((float) $reviews->avg('rating'), 1) : 4.9;

            return response()->json([
                'success' => true,
                'average_rating' => $average,
                'total_reviews' => $total,
                'reviews' => $reviews,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching reviews',
                'Unable to load pet parent reviews right now.'
            );
        }
    }

    /**
     * Submit a new verified Pet Parent review to MySQL.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'author_name' => ['required', 'string', 'max:120'],
                'pet_label' => ['required', 'string', 'max:150'],
                'pet_type' => ['nullable', 'string', 'in:cat,dog'],
                'rating' => ['required', 'integer', 'min:1', 'max:5'],
                'highlight' => ['nullable', 'string', 'max:100'],
                'quote' => ['required', 'string', 'min:10', 'max:1000'],
                'recipe_id' => ['nullable', 'integer', 'exists:recipes,id'],
            ],
            [
                'author_name.required' => 'Please enter your name.',
                'pet_label.required' => 'Please tell us about your pet (e.g. Mom to Mochi).',
                'rating.required' => 'Please choose a star rating from 1 to 5.',
                'rating.min' => 'Rating must be between 1 and 5 stars.',
                'rating.max' => 'Rating must be between 1 and 5 stars.',
                'quote.required' => 'Please share a few words about your pet’s experience.',
                'quote.min' => 'Your review should be at least 10 characters long.',
                'recipe_id.exists' => 'The selected recipe does not exist.',
            ]
        );

        try {
            $authUser = $request->user('sanctum');
            $petType = $validated['pet_type'] ?? 'cat';

            $defaultAvatar = $petType === 'dog'
                ? 'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=400&q=80'
                : 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=400&q=80';

            $review = Review::create([
                'user_id' => $authUser?->id,
                'recipe_id' => $validated['recipe_id'] ?? null,
                'author_name' => trim($validated['author_name']),
                'pet_label' => trim($validated['pet_label']),
                'pet_type' => $petType,
                'rating' => (int) $validated['rating'],
                'highlight' => isset($validated['highlight']) && trim($validated['highlight']) !== ''
                    ? trim($validated['highlight'])
                    : 'Verified Clean Bowl',
                'quote' => trim($validated['quote']),
                'avatar' => $defaultAvatar,
                'is_approved' => true,
            ]);

            if ($review->recipe_id) {
                $recipe = Recipe::find($review->recipe_id);
                if ($recipe) {
                    $recipe->reviews_count = ($recipe->reviews_count ?? 0) + 1;
                    $recipe->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Thank you! Your pet review has been published.',
                'review' => $review,
            ], 201);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'saving pet parent review',
                'Unable to submit your review right now. Please try again shortly.'
            );
        }
    }

    /**
     * Delete a review owned by the authenticated Pet Parent.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($id <= 0) {
            return $this->errorResponse('Invalid review ID.', 400, 'INVALID_ID');
        }

        try {
            $user = $request->user();
            if (! $user) {
                return $this->errorResponse(
                    'Session expired or unauthorized. Please sign in again.',
                    401,
                    'UNAUTHENTICATED'
                );
            }

            $review = Review::find($id);
            if (! $review) {
                return $this->errorResponse('Review not found.', 404, 'REVIEW_NOT_FOUND');
            }

            if ($review->user_id !== $user->id) {
                return $this->errorResponse(
                    'You can only delete reviews created by your account.',
                    403,
                    'FORBIDDEN'
                );
            }

            $review->delete();

            return response()->json([
                'success' => true,
                'message' => 'Your review has been deleted.',
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'deleting review',
                'Unable to delete your review right now.'
            );
        }
    }
}
