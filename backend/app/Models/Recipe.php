<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'name',
    'category',
    'pet_type',
    'badge',
    'protein',
    'moisture',
    'calories',
    'price',
    'rating',
    'reviews_count',
    'superfoods',
    'image',
    'description',
    'is_active',
])]
class Recipe extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'float',
            'reviews_count' => 'integer',
            'superfoods' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
