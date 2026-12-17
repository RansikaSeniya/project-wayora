<?php

namespace Database\Seeders;

use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Seed initial verified Pet Parent reviews into MySQL.
     */
    public function run(): void
    {
        $reviews = [
            [
                'author_name' => 'Amaya Perera',
                'pet_label' => 'Mom to Mochi (Persian Cat)',
                'pet_type' => 'cat',
                'rating' => 5,
                'highlight' => 'Zero Leftover Kibbles',
                'quote' => 'Mochi used to sniff dry pellets and walk away. Now she runs to the kitchen the second she hears the Wayora pouch tear open!',
                'avatar' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=400&q=80',
                'is_approved' => true,
            ],
            [
                'author_name' => 'Daniel K.',
                'pet_label' => 'Dad to Oliver (Scottish Fold)',
                'pet_type' => 'cat',
                'rating' => 5,
                'highlight' => 'Softer Coat in 21 Days',
                'quote' => "Within 3 weeks of switching to Wayora, Oliver's shedding dropped dramatically and his coat feels like plush velvet. Worth every cent.",
                'avatar' => 'https://images.unsplash.com/photo-1561948955-570b270e7c36?auto=format&fit=crop&w=400&q=80',
                'is_approved' => true,
            ],
            [
                'author_name' => 'Nethmi Silva',
                'pet_label' => 'Mom to Leo (Golden Puppy)',
                'pet_type' => 'dog',
                'rating' => 5,
                'highlight' => '100% Clean Digestion',
                'quote' => "You can actually see real shredded meat and pumpkin pieces. Leo's digestion is finally consistent and his energy at the park is incredible.",
                'avatar' => 'https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?auto=format&fit=crop&w=400&q=80',
                'is_approved' => true,
            ],
        ];

        foreach ($reviews as $item) {
            Review::updateOrCreate(
                [
                    'author_name' => $item['author_name'],
                    'pet_label' => $item['pet_label'],
                ],
                $item
            );
        }
    }
}
