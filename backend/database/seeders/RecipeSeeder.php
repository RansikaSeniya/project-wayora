<?php

namespace Database\Seeders;

use App\Models\Recipe;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    /**
     * Seed the 6 signature Wayora pet nutrition recipes into MySQL.
     */
    public function run(): void
    {
        $recipes = [
            [
                'slug' => 'wild-salmon-pumpkin-bisque',
                'name' => 'Wild Salmon & Pumpkin Bisque',
                'category' => 'Cats',
                'pet_type' => 'cat',
                'badge' => 'Best Seller',
                'protein' => '42% Protein',
                'moisture' => '78% Moisture',
                'calories' => '380 kcal / cup',
                'price' => 24.00,
                'rating' => '4.9',
                'reviews_count' => 218,
                'superfoods' => ['Pacific Salmon', 'Organic Pumpkin', 'Flaxseed'],
                'image' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=900&q=85',
                'description' => 'Wild-caught Pacific salmon fillets gently steamed in fish bone broth with sweet pumpkin for hairball control and a glossy coat.',
                'is_active' => true,
            ],
            [
                'slug' => 'free-range-chicken-cranberry',
                'name' => 'Free-Range Chicken & Cranberry',
                'category' => 'Cats',
                'pet_type' => 'cat',
                'badge' => 'Urinary Care',
                'protein' => '45% Protein',
                'moisture' => '80% Moisture',
                'calories' => '410 kcal / cup',
                'price' => 22.00,
                'rating' => '5.0',
                'reviews_count' => 184,
                'superfoods' => ['Chicken Breast', 'Whole Cranberries', 'Taurine'],
                'image' => 'https://images.unsplash.com/photo-1573865526739-10659fec78a5?auto=format&fit=crop&w=900&q=85',
                'description' => 'Shredded cage-free chicken breast paired with tart organic cranberries to support urinary tract pH and lean muscle tone.',
                'is_active' => true,
            ],
            [
                'slug' => 'grass-fed-beef-sweet-potato',
                'name' => 'Grass-Fed Beef & Sweet Potato',
                'category' => 'Dogs',
                'pet_type' => 'dog',
                'badge' => 'High Energy',
                'protein' => '38% Protein',
                'moisture' => '75% Moisture',
                'calories' => '450 kcal / cup',
                'price' => 28.00,
                'rating' => '4.9',
                'reviews_count' => 312,
                'superfoods' => ['Pasture Beef', 'Sweet Potato', 'Blueberries'],
                'image' => 'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?auto=format&fit=crop&w=900&q=85',
                'description' => 'Hearty pasture-raised beef slow-cooked with beta-carotene sweet potatoes, garden carrots, and cold-pressed salmon oil.',
                'is_active' => true,
            ],
            [
                'slug' => 'tender-turkey-goat-milk-mousse',
                'name' => 'Tender Turkey & Goat Milk Mousse',
                'category' => 'Kittens & Puppies',
                'pet_type' => 'cat',
                'badge' => 'Gentle Growth',
                'protein' => '44% Protein',
                'moisture' => '82% Moisture',
                'calories' => '395 kcal / cup',
                'price' => 25.00,
                'rating' => '5.0',
                'reviews_count' => 146,
                'superfoods' => ['Farm Turkey', 'Raw Goat Milk', 'DHA Algae'],
                'image' => 'https://images.unsplash.com/photo-1592194996308-7b43878e84a6?auto=format&fit=crop&w=900&q=85',
                'description' => 'Silky whipped mousse enriched with probiotic goat milk and marine DHA for brain development and tiny sensitive tummies.',
                'is_active' => true,
            ],
            [
                'slug' => 'ocean-cod-green-lipped-mussel',
                'name' => 'Ocean Cod & Green Lipped Mussel',
                'category' => 'Cats',
                'pet_type' => 'cat',
                'badge' => 'Joint & Coat',
                'protein' => '43% Protein',
                'moisture' => '79% Moisture',
                'calories' => '365 kcal / cup',
                'price' => 26.00,
                'rating' => '4.9',
                'reviews_count' => 129,
                'superfoods' => ['Alaskan Cod', 'NZ Green Mussel', 'Kelp'],
                'image' => 'https://images.unsplash.com/photo-1533738363-b7f9aef128ce?auto=format&fit=crop&w=900&q=85',
                'description' => 'Flaky white ocean cod combined with New Zealand green-lipped mussels for natural glucosamine, joint mobility, and skin hydration.',
                'is_active' => true,
            ],
            [
                'slug' => 'roast-duck-butternut-squash',
                'name' => 'Roast Duck & Butternut Squash',
                'category' => 'Dogs',
                'pet_type' => 'dog',
                'badge' => 'Hypoallergenic',
                'protein' => '40% Protein',
                'moisture' => '76% Moisture',
                'calories' => '430 kcal / cup',
                'price' => 29.00,
                'rating' => '5.0',
                'reviews_count' => 195,
                'superfoods' => ['Novel Duck Protein', 'Butternut Squash', 'Turmeric'],
                'image' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=900&q=85',
                'description' => 'Single-source novel duck protein ideal for dogs with chicken or beef sensitivities, blended with soothing squash and golden turmeric.',
                'is_active' => true,
            ],
        ];

        foreach ($recipes as $recipe) {
            Recipe::updateOrCreate(['slug' => $recipe['slug']], $recipe);
        }
    }
}
