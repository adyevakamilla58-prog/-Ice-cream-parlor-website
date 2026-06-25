<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Шарики мороженого',
                'slug' => 'scoops',
                'description' => 'Классические шарики мороженого с разными вкусами',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Десерты',
                'slug' => 'desserts',
                'description' => 'Авторские десерты с мороженым',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Напитки',
                'slug' => 'drinks',
                'description' => 'Милкшейки и латте с мороженым',
                'sort_order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
