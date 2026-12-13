<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'pet_name',
    'pet_type',
    'age_bracket',
    'weight_kg',
    'activity_level',
    'health_goals',
    'daily_calories',
    'daily_pouches',
    'monthly_pouches',
    'primary_recipe',
    'secondary_recipe',
    'monthly_price',
    'is_paused',
])]
class MealPlan extends Model
{
    protected function casts(): array
    {
        return [
            'weight_kg' => 'float',
            'health_goals' => 'array',
            'daily_calories' => 'integer',
            'daily_pouches' => 'float',
            'monthly_pouches' => 'integer',
            'monthly_price' => 'float',
            'is_paused' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
