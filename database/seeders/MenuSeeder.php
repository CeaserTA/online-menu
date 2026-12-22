<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    /**
     * Seed the initial menu from docs/MENU_DATA.md.
     *
     * Safe to run multiple times and never overwrites staff edits:
     * if any categories or menu items already exist, seeding is skipped.
     */
    public function run(): void
    {
        if (Category::query()->exists() || MenuItem::query()->exists()) {
            $this->command?->info('Menu data already exists; skipping MenuSeeder to preserve staff edits.');

            return;
        }

        $menu = [
            'Breakfast & Snacks' => [
                ['name' => 'Agatogo', 'price' => 3500],
                ['name' => 'Chapati', 'price' => 1000],
                ['name' => 'Mandazi', 'price' => 500],
                ['name' => 'Samosas', 'price' => 1500],
                ['name' => 'Omelettes', 'price' => 2000],
                ['name' => 'Bread', 'price' => 1000],
                ['name' => 'Potatoes', 'price' => 1500],
            ],
            'Drinks & Beverages' => [
                ['name' => 'Spiced & Milky Tea (Icyayi)', 'price' => 1500],
                ['name' => 'Amata', 'price' => 1500],
                ['name' => 'Ikivuguto', 'price' => 1500],
                ['name' => 'Coffee (Ikawa)', 'price' => 1500],
                ['name' => 'Black Tea', 'price' => 1000],
                ['name' => 'Green Tea', 'price' => 1500],
                ['name' => 'Fresh Fruit Juices', 'price' => 2500],
            ],
            'Traditional Mélange & Staples' => [
                ['name' => 'Mélange with Meat', 'price' => 4000],
                ['name' => 'Mélange with Beans', 'price' => 2500],
                ['name' => 'Mélange with Groundnuts', 'price' => 3000],
                ['name' => 'Mélange with Isombe', 'price' => 3000],
                ['name' => 'Rice & Pilao', 'price' => 3500],
                ['name' => 'Ubugali', 'price' => 1500],
            ],
            'Meats, Fish & Mains' => [
                ['name' => 'Beef Stew', 'price' => 4500],
                ['name' => 'Goat Meat & Brochettes', 'price' => 5000],
                ['name' => 'Chicken', 'price' => 5500],
                ['name' => 'Fish', 'price' => 6500],
                ['name' => 'Sweet Potatoes & Cassava', 'price' => 1500],
                ['name' => 'Chips (Fries) & Salads', 'price' => 2000],
            ],
            'Soft Drinks' => [
                ['name' => 'Sodas (Coca-Cola, Fanta, Sprite)', 'price' => 1000],
                ['name' => 'Bottled Mineral Water', 'price' => 800],
                ['name' => 'Sparkling Water', 'price' => 1200],
                ['name' => 'Malt Drinks & Novida', 'price' => 1200],
            ],
        ];

        DB::transaction(function () use ($menu): void {
            $categoryOrder = 1;

            foreach ($menu as $categoryName => $items) {
                $category = Category::query()->create([
                    'name' => $categoryName,
                    'sort_order' => $categoryOrder++,
                ]);

                $itemOrder = 1;
                foreach ($items as $item) {
                    MenuItem::query()->create([
                        'category_id' => $category->id,
                        'name' => $item['name'],
                        'price' => $item['price'],
                        'image_path' => null,
                        'sort_order' => $itemOrder++,
                    ]);
                }
            }
        });
    }
}
