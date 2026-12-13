<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RecipeController extends Controller
{
    /**
     * List active Wayora fresh recipes with optional category and search filters.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Recipe::query()->where('is_active', true);

            $category = $request->query('category');
            if (is_string($category) && $category !== '' && strtolower($category) !== 'all') {
                $query->where('category', $category);
            }

            $search = $request->query('search');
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
                'recipes' => $recipes,
            ]);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to fetch recipes due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to load recipes right now. Please try again shortly.',
            ], 500);
        }
    }

    /**
     * Get full nutrition details for a single recipe by ID.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $recipe = Recipe::where('id', $id)->where('is_active', true)->first();

            if (! $recipe) {
                return response()->json([
                    'message' => 'Recipe not found.',
                ], 404);
            }

            return response()->json([
                'recipe' => $recipe,
            ]);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to fetch recipe detail due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to load recipe details right now.',
            ], 500);
        }
    }
}
