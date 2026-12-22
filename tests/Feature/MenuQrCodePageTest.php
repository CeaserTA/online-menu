<?php

namespace Tests\Feature;

use App\Filament\Pages\MenuQrCode;
use App\Models\User;
use App\Services\MenuQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class MenuQrCodePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_qr_code_page(): void
    {
        $this->get('/admin/menu-qr-code')->assertRedirect('/admin/login');
    }

    public function test_non_staff_users_are_forbidden_from_qr_code_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/menu-qr-code')->assertForbidden();
    }

    public function test_staff_can_view_qr_code_page_with_configured_url_and_svg(): void
    {
        config(['restaurant.menu_public_url' => 'https://amahoro.example.com/menu']);

        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get('/admin/menu-qr-code');

        $response->assertOk();
        $response->assertSee('Menu Link');
        $response->assertSee('https://amahoro.example.com/menu');
        $response->assertSee('<svg', false);
        $response->assertSee('Download SVG');
        $response->assertDontSee('MENU_PUBLIC_URL');
        $response->assertDontSee('imagick');
    }

    public function test_staff_can_download_svg_qr_code(): void
    {
        config(['restaurant.menu_public_url' => 'https://amahoro.example.com/menu']);

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        Livewire::test(MenuQrCode::class)
            ->assertActionVisible('downloadSvg')
            ->callAction('downloadSvg')
            ->assertFileDownloaded('amahoro-restaurant-menu-qr.svg', content: app(MenuQrCodeService::class)->generateSvg(1000));
    }

    public function test_png_download_is_hidden_when_imagick_is_unavailable(): void
    {
        $mock = Mockery::mock(MenuQrCodeService::class)->makePartial();
        $mock->shouldReceive('supportsPng')->andReturn(false);
        $this->app->instance(MenuQrCodeService::class, $mock);

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        Livewire::test(MenuQrCode::class)
            ->assertActionVisible('downloadSvg')
            ->assertActionHidden('downloadPng');
    }

    public function test_png_download_is_offered_and_downloads_when_imagick_is_available(): void
    {
        $fakePng = "\x89PNG\r\n\x1a\nfake-png-bytes";

        $mock = Mockery::mock(MenuQrCodeService::class)->makePartial();
        $mock->shouldReceive('supportsPng')->andReturn(true);
        $mock->shouldReceive('generatePng')->with(1000)->andReturn($fakePng);
        $this->app->instance(MenuQrCodeService::class, $mock);

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        Livewire::test(MenuQrCode::class)
            ->assertActionVisible('downloadPng')
            ->callAction('downloadPng')
            ->assertFileDownloaded('amahoro-restaurant-menu-qr.png', content: $fakePng);
    }

    public function test_qr_code_encodes_menu_public_url_dynamically(): void
    {
        $service = app(MenuQrCodeService::class);

        config(['restaurant.menu_public_url' => 'https://demo.company.test/menu']);
        $demoSvg = $service->generateSvg(280);

        config(['restaurant.menu_public_url' => 'https://amahororestaurant.rw/menu']);
        $finalSvg = $service->generateSvg(280);

        $this->assertStringContainsString('<svg', $demoSvg);
        $this->assertStringContainsString('<svg', $finalSvg);
        $this->assertNotSame($demoSvg, $finalSvg);
    }
}
