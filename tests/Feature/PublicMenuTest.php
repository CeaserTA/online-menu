<?php

namespace Tests\Feature;

use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_menu(): void
    {
        $this->get('/')->assertRedirect('/menu');
    }

    public function test_public_menu_displays_all_seeded_categories_and_items_in_order(): void
    {
        $this->seed(MenuSeeder::class);

        $response = $this->get('/menu');

        $response->assertOk();
        $response->assertSee('AMAHORO RESTAURANT');
        $response->assertSee('Authentic local cuisine');
        $response->assertSee('Kigali, Rwanda');
        $response->assertSee('Open daily 11:00 AM – 10:00 PM');
        $response->assertDontSee('tel:');

        $response->assertSeeInOrder([
            'Breakfast & Snacks',
            'Drinks & Beverages',
            'Traditional Mélange & Staples',
            'Meats, Fish & Mains',
            'Soft Drinks',
        ]);

        $response->assertSee('Agatogo');
        $response->assertSee('3,500 RWF');
        $response->assertSee('Mandazi');
        $response->assertSee('500 RWF');
        $response->assertSee('Malt Drinks & Novida');
        $response->assertSee('1,200 RWF');
    }

    public function test_public_menu_renders_lazy_loaded_photo_and_placeholder_when_missing(): void
    {
        $category = Category::factory()->create(['name' => 'Breakfast', 'sort_order' => 1]);

        MenuItem::factory()->for($category)->create([
            'name' => 'Dish With Photo',
            'price' => 3500,
            'image_path' => 'menu-items/agatogo.jpg',
            'sort_order' => 1,
        ]);

        MenuItem::factory()->for($category)->create([
            'name' => 'Dish Without Photo',
            'price' => 1000,
            'image_path' => null,
            'sort_order' => 2,
        ]);

        $response = $this->get('/menu');

        $response->assertOk();
        $response->assertSee('/storage/menu-items/agatogo.jpg', false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('data-placeholder="menu-item-photo"', false);
    }

    public function test_admin_price_edit_appears_on_public_menu_on_next_load(): void
    {
        $this->seed(MenuSeeder::class);

        $staff = User::factory()->staff()->create();
        $agatogo = MenuItem::query()->where('name', 'Agatogo')->firstOrFail();

        $this->actingAs($staff);

        Livewire::test(EditMenuItem::class, ['record' => $agatogo->getRouteKey()])
            ->fillForm([
                'price' => 4100,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        auth()->logout();

        $response = $this->get('/menu');

        $response->assertOk();
        $response->assertSee('Agatogo');
        $response->assertSee('4,100 RWF');
    }

    public function test_empty_categories_are_hidden_from_public_menu(): void
    {
        Category::factory()->create(['name' => 'Empty Category', 'sort_order' => 1]);
        $populated = Category::factory()->create(['name' => 'Populated Category', 'sort_order' => 2]);
        MenuItem::factory()->for($populated)->create(['name' => 'Chapati', 'price' => 1000, 'sort_order' => 1]);

        $response = $this->get('/menu');

        $response->assertOk();
        $response->assertDontSee('Empty Category');
        $response->assertSee('Populated Category');
        $response->assertSee('Chapati');
    }

    public function test_phone_number_renders_only_when_configured(): void
    {
        config(['restaurant.phone' => '+250 788 000 000']);

        $response = $this->get('/menu');

        $response->assertOk();
        $response->assertSee('tel:+250788000000', false);
        $response->assertSee('+250 788 000 000');
    }
}
