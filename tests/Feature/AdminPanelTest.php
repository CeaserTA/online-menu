<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_blocked_from_admin_panel_and_resources(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/categories')->assertRedirect('/admin/login');
        $this->get('/admin/categories/create')->assertRedirect('/admin/login');
        $this->get('/admin/menu-items')->assertRedirect('/admin/login');
        $this->get('/admin/menu-items/create')->assertRedirect('/admin/login');
    }

    public function test_non_staff_users_are_forbidden_from_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/categories')->assertForbidden();
        $this->actingAs($user)->get('/admin/menu-items')->assertForbidden();
    }

    public function test_authorised_staff_can_access_admin_panel_and_resources(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/categories')->assertOk();
        $this->actingAs($staff)->get('/admin/menu-items')->assertOk();
    }

    public function test_staff_can_add_edit_reorder_and_delete_empty_category(): void
    {
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => 'Desserts',
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $desserts = Category::query()->where('name', 'Desserts')->firstOrFail();
        $drinks = Category::factory()->create(['name' => 'Hot Drinks', 'sort_order' => 2]);

        Livewire::test(EditCategory::class, ['record' => $desserts->getRouteKey()])
            ->fillForm([
                'name' => 'Sweet Desserts',
                'sort_order' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Sweet Desserts', $desserts->fresh()->name);

        Livewire::test(ListCategories::class)
            ->call('reorderTable', [(string) $drinks->id, (string) $desserts->id]);

        $this->assertSame(1, $drinks->fresh()->sort_order);
        $this->assertSame(2, $desserts->fresh()->sort_order);

        Livewire::test(EditCategory::class, ['record' => $desserts->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('categories', ['id' => $desserts->id]);
    }

    public function test_staff_cannot_delete_category_that_still_has_items(): void
    {
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        $category = Category::factory()->create(['name' => 'Breakfast', 'sort_order' => 1]);
        MenuItem::factory()->for($category)->create(['name' => 'Agatogo', 'price' => 3500]);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_staff_can_add_edit_reorder_and_delete_menu_items_with_price_validation(): void
    {
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        $category = Category::factory()->create(['name' => 'Mains', 'sort_order' => 1]);

        // Reject invalid prices (negative and decimal)
        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Invalid Price Dish',
                'price' => -500,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['price']);

        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Decimal Price Dish',
                'price' => 1500.50,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['price']);

        // Create valid item
        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Beef Stew',
                'price' => 4500,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $beefStew = MenuItem::query()->where('name', 'Beef Stew')->firstOrFail();
        $chicken = MenuItem::factory()->for($category)->create([
            'name' => 'Chicken',
            'price' => 5500,
            'sort_order' => 2,
        ]);

        // Table renders formatted RWF price
        Livewire::test(ListMenuItems::class)
            ->assertCanSeeTableRecords([$beefStew, $chicken])
            ->assertSee('4,500 RWF');

        // Edit price
        Livewire::test(EditMenuItem::class, ['record' => $beefStew->getRouteKey()])
            ->fillForm([
                'price' => 4800,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(4800, $beefStew->fresh()->price);

        // Reorder menu items
        Livewire::test(ListMenuItems::class)
            ->call('reorderTable', [(string) $chicken->id, (string) $beefStew->id]);

        $this->assertSame(1, $chicken->fresh()->sort_order);
        $this->assertSame(2, $beefStew->fresh()->sort_order);

        // Delete item
        Livewire::test(EditMenuItem::class, ['record' => $beefStew->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('menu_items', ['id' => $beefStew->id]);
    }

    public function test_photo_upload_validation_and_cleanup_on_replace_and_delete(): void
    {
        Storage::fake('public');

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        $category = Category::factory()->create();

        // Reject unsupported file type at upload
        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Bad File Item',
                'price' => 1000,
                'sort_order' => 1,
                'image_path' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
            ])
            ->assertHasFormErrors(['image_path']);

        // Reject oversized image (> 2 MB) at upload
        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Huge Photo Item',
                'price' => 1000,
                'sort_order' => 1,
                'image_path' => UploadedFile::fake()->image('huge.jpg')->size(2049),
            ])
            ->assertHasFormErrors(['image_path']);

        // Upload valid photo
        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Agatogo Special',
                'price' => 3500,
                'sort_order' => 1,
                'image_path' => UploadedFile::fake()->image('agatogo.jpg', 400, 300),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = MenuItem::query()->where('name', 'Agatogo Special')->firstOrFail();
        $firstPhoto = $item->image_path;

        $this->assertNotNull($firstPhoto);
        Storage::disk('public')->assertExists($firstPhoto);

        // Replace photo -> old photo removed from disk
        $replacementPath = UploadedFile::fake()->image('agatogo-new.png', 400, 300)->store('menu-items', 'public');
        $item->update(['image_path' => $replacementPath]);

        Storage::disk('public')->assertMissing($firstPhoto);
        Storage::disk('public')->assertExists($replacementPath);

        // Delete item -> current photo removed from disk
        $item->delete();

        Storage::disk('public')->assertMissing($replacementPath);
    }
}
