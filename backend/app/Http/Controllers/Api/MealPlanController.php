<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealPlan;
use App\Traits\ApiErrorResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MealPlanController extends Controller
{
    use ApiErrorResponses;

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
                'health_goals' => ['nullable', 'array', 'max:10'],
                'health_goals.*' => ['string', 'max:50'],
                'primary_recipe' => ['nullable', 'string', 'max:255'],
                'secondary_recipe' => ['nullable', 'string', 'max:255'],
            ],
            [
                'pet_name.required' => 'Please enter your pet’s name.',
                'pet_type.in' => 'Pet type must be either cat or dog.',
                'age_bracket.in' => 'Please choose baby, adult, or senior life stage.',
                'weight_kg.required' => 'Please enter your pet’s weight.',
                'weight_kg.min' => 'Pet weight must be at least 0.5 kg.',
                'weight_kg.max' => 'Pet weight cannot exceed 80 kg.',
                'activity_level.in' => 'Please choose chill, playful, or athletic activity level.',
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
                'success' => true,
                'message' => 'Custom meal plan saved for '.$plan->pet_name.'!',
                'meal_plan' => $plan,
            ], 201);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'saving meal plan',
                'Unable to save your meal plan right now. Please try again shortly.'
            );
        }
    }

    /**
     * List all saved pet meal plans for the signed-in Pet Parent.
     */
    public function myPlans(Request $request): JsonResponse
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

            $plans = MealPlan::where('user_id', $user->id)
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'meal_plans' => $plans,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching user meal plans',
                'Unable to load your saved meal plans right now.'
            );
        }
    }

    /**
     * Pause/resume or swap recipes on a saved pet meal plan.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if ($id <= 0) {
            return $this->errorResponse(
                'Invalid meal plan ID.',
                400,
                'INVALID_ID'
            );
        }

        $validated = $request->validate(
            [
                'is_paused' => ['sometimes', 'boolean'],
                'primary_recipe' => ['sometimes', 'string', 'max:255'],
                'secondary_recipe' => ['sometimes', 'nullable', 'string', 'max:255'],
            ],
            [
                'is_paused.boolean' => 'Pause status must be true or false.',
                'primary_recipe.string' => 'Primary recipe must be a valid recipe name.',
            ]
        );

        if (count($validated) === 0) {
            return $this->errorResponse(
                'Please provide at least one field to update (pause status or recipe).',
                422,
                'EMPTY_UPDATE'
            );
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

            $plan = MealPlan::where('id', $id)
                ->where('user_id', $user->id)
                ->first();

            if (! $plan) {
                return $this->errorResponse(
                    'Meal plan not found for your account.',
                    404,
                    'MEAL_PLAN_NOT_FOUND'
                );
            }

            $plan->fill($validated);
            $plan->save();

            return response()->json([
                'success' => true,
                'message' => 'Meal plan updated successfully.',
                'meal_plan' => $plan,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'updating meal plan',
                'Unable to update your meal plan right now.'
            );
        }
    }
}
