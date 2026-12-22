<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_seeder_creates_5_categories_and_30_items_in_exact_order(): void
    {
        $this->seed(MenuSeeder::class);

        $categories = Category::query()->ordered()->with(['menuItems' => fn ($q) => $q->ordered()])->get();

        $this->assertCount(5, $categories);
        $this->assertSame(30, MenuItem::query()->count());

        $this->assertSame([
            'Breakfast & Snacks',
            'Drinks & Beverages',
            'Traditional Mélange & Staples',
            'Meats, Fish & Mains',
            'Soft Drinks',
        ], $categories->pluck('name')->all());

        $this->assertSame([7, 7, 6, 6, 4], $categories->map(fn (Category $c) => $c->menuItems->count())->all());

        $agatogo = $categories[0]->menuItems->first();
        $this->assertSame('Agatogo', $agatogo->name);
        $this->assertSame(3500, $agatogo->price);
        $this->assertSame('3,500 RWF', $agatogo->formatted_price);

        $lastDrink = $categories[4]->menuItems->last();
        $this->assertSame('Malt Drinks & Novida', $lastDrink->name);
        $this->assertSame(1200, $lastDrink->price);
        $this->assertSame('1,200 RWF', $lastDrink->formatted_price);
    }

    public function test_menu_seeder_is_safe_to_run_twice_and_never_overwrites_staff_edits(): void
    {
        $this->seed(MenuSeeder::class);

        $agatogo = MenuItem::query()->where('name', 'Agatogo')->firstOrFail();
        $agatogo->update(['price' => 4200]);

        $bread = MenuItem::query()->where('name', 'Bread')->firstOrFail();
        $bread->update(['name' => 'Fresh Bread']);

        MenuItem::query()->where('name', 'Potatoes')->delete();

        // Run the seeder a second time
        $this->seed(MenuSeeder::class);

        $this->assertSame(5, Category::query()->count());
        $this->assertSame(29, MenuItem::query()->count());
        $this->assertSame(4200, $agatogo->fresh()->price);
        $this->assertTrue(MenuItem::query()->where('name', 'Fresh Bread')->exists());
        $this->assertFalse(MenuItem::query()->where('name', 'Bread')->exists());
        $this->assertFalse(MenuItem::query()->where('name', 'Potatoes')->exists());
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $item = MenuItem::factory()->for($category)->create();

        $this->assertFalse($category->delete());
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $item->delete();

        $this->assertTrue($category->delete());
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_menu_item_formats_price_in_rwf(): void
    {
        $item = MenuItem::factory()->make(['price' => 3500]);
        $smallItem = MenuItem::factory()->make(['price' => 500]);

        $this->assertSame('3,500 RWF', $item->formatted_price);
        $this->assertSame('500 RWF', $smallItem->formatted_price);
    }

    public function test_restaurant_config_has_expected_values_and_empty_phone(): void
    {
        $this->assertSame('Amahoro Restaurant', config('restaurant.name'));
        $this->assertSame('Authentic local cuisine', config('restaurant.tagline'));
        $this->assertSame('Kigali, Rwanda', config('restaurant.location'));
        $this->assertSame('', config('restaurant.phone'));
        $this->assertNotEmpty(config('restaurant.hours'));
        $this->assertStringEndsWith('/menu', (string) config('restaurant.menu_public_url'));
    }

    public function test_factories_create_valid_relationships(): void
    {
        $item = MenuItem::factory()->create();

        $this->assertInstanceOf(Category::class, $item->category);
        $this->assertTrue($item->category->menuItems->contains($item));
    }
}
