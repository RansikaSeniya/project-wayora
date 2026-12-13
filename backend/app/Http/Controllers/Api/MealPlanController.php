<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealPlan;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MealPlanController extends Controller
{
    /**
     * Calculate and save a custom pet meal plan to MySQL.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'pet_name' => ['required', 'string', 'max:120'],
                'pet_type' => ['required', 'string', 'in:cat,dog'],
                'age_bracket' => ['required', 'string', 'in:baby,adult,senior'],
                'weight_kg' => ['required', 'numeric', 'min:0.5', 'max:80'],
                'activity_level' => ['required', 'string', 'in:chill,playful,athletic'],
                'health_goals' => ['nullable', 'array'],
                'health_goals.*' => ['string', 'max:50'],
                'primary_recipe' => ['nullable', 'string', 'max:255'],
                'secondary_recipe' => ['nullable', 'string', 'max:255'],
            ],
            [
                'pet_name.required' => 'Please enter your pet’s name.',
                'weight_kg.required' => 'Please enter your pet’s weight.',
            ]
        );

        $petType = $validated['pet_type'];
        $weightKg = (float) $validated['weight_kg'];

        $baseKcalPerKg = $petType === 'cat' ? 52 : 46;
        $activityMultiplier = match ($validated['activity_level']) {
            'chill' => 0.9,
            'athletic' => 1.25,
            default => 1.05,
        };
        $ageFactor = match ($validated['age_bracket']) {
            'baby' => 1.2,
            'senior' => 0.92,
            default => 1.0,
        };

        $dailyCalories = (int) round($weightKg * $baseKcalPerKg * $activityMultiplier * $ageFactor);
        $dailyPouches = max(1.0, round(($dailyCalories / 140) * 2) / 2);
        $monthlyPouches = (int) round($dailyPouches * 28);
        $monthlyPrice = round(($petType === 'cat' ? 54.0 : 61.0) * 0.8, 2);

        $defaultPrimary = $petType === 'cat'
            ? 'Wild Pacific Salmon & Sweet Pumpkin'
            : 'Pasture-Raised Beef & Sweet Carrot';
        $defaultSecondary = $petType === 'cat'
            ? 'Steamed Cage-Free Chicken & Broth'
            : 'Roast Duck & Butternut Squash';

        try {
            $authUser = $request->user('sanctum');

            $plan = MealPlan::create([
                'user_id' => $authUser?->id,
                'pet_name' => trim($validated['pet_name']),
                'pet_type' => $petType,
                'age_bracket' => $validated['age_bracket'],
                'weight_kg' => $weightKg,
                'activity_level' => $validated['activity_level'],
                'health_goals' => $validated['health_goals'] ?? ['coat', 'picky'],
                'daily_calories' => $dailyCalories,
                'daily_pouches' => $dailyPouches,
                'monthly_pouches' => $monthlyPouches,
                'primary_recipe' => $validated['primary_recipe'] ?? $defaultPrimary,
                'secondary_recipe' => $validated['secondary_recipe'] ?? $defaultSecondary,
                'monthly_price' => $monthlyPrice,
                'is_paused' => false,
            ]);

            return response()->json([
                'message' => 'Custom meal plan saved for '.$plan->pet_name.'!',
                'meal_plan' => $plan,
            ], 201);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to save meal plan due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to save your meal plan right now. Please try again shortly.',
            ], 500);
        }
    }

    /**
     * List all saved pet meal plans for the signed-in Pet Parent.
     */
    public function myPlans(Request $request): JsonResponse
    {
        try {
            $plans = MealPlan::where('user_id', $request->user()->id)
                ->latest()
                ->get();

            return response()->json([
                'meal_plans' => $plans,
            ]);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to fetch user meal plans due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to load your saved meal plans right now.',
            ], 500);
        }
    }

    /**
     * Pause/resume or swap recipes on a saved pet meal plan.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_paused' => ['sometimes', 'boolean'],
            'primary_recipe' => ['sometimes', 'string', 'max:255'],
            'secondary_recipe' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        try {
            $plan = MealPlan::where('id', $id)
                ->where('user_id', $request->user()->id)
                ->first();

            if (! $plan) {
                return response()->json([
                    'message' => 'Meal plan not found for your account.',
                ], 404);
            }

            $plan->fill($validated);
            $plan->save();

            return response()->json([
                'message' => 'Meal plan updated successfully.',
                'meal_plan' => $plan,
            ]);
        } catch (QueryException|\PDOException $e) {
            Log::error('Failed to update meal plan due to database error', [
                'code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to update your meal plan right now.',
            ], 500);
        }
    }
}
