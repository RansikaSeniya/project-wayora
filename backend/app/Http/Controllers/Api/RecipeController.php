<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use App\Traits\ApiErrorResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    use ApiErrorResponses;

    /**
     * List active Wayora fresh recipes with optional category and search filters.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'category' => ['nullable', 'string', 'max:60'],
                'search' => ['nullable', 'string', 'max:100'],
            ],
            [
                'search.max' => 'Search query may not exceed 100 characters.',
            ]
        );

        try {
            $query = Recipe::query()->where('is_active', true);

            $category = $validated['category'] ?? null;
            if (is_string($category) && $category !== '' && strtolower($category) !== 'all') {
                $query->where('category', $category);
            }

            $search = $validated['search'] ?? null;
            if (is_string($search) && trim($search) !== '') {
                $term = '%'.trim($search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('badge', 'like', $term);
                });
            }

            $recipes = $query->orderBy('id')->get();

            return response()->json([
                'success' => true,
                'recipes' => $recipes,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching recipes catalog',
                'Unable to load recipes right now. Please try again shortly.'
            );
        }
    }

    /**
     * Get full nutrition details for a single recipe by ID.
     */
    public function show(int $id): JsonResponse
    {
        if ($id <= 0) {
            return $this->errorResponse(
                'Invalid recipe ID.',
                400,
                'INVALID_ID'
            );
        }

        try {
            $recipe = Recipe::where('id', $id)->where('is_active', true)->first();

            if (! $recipe) {
                return $this->errorResponse(
                    'Recipe not found.',
                    404,
                    'RECIPE_NOT_FOUND'
                );
            }

            return response()->json([
                'success' => true,
                'recipe' => $recipe,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching recipe detail',
                'Unable to load recipe details right now.'
            );
        }
    }
}
