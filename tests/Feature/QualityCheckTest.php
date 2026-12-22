<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MenuSeeder;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class QualityCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_is_rate_limited_after_repeated_failed_attempts(): void
    {
        RateLimiter::clear('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));

        $staff = User::factory()->staff()->create([
            'email' => 'staff@amahoro.test',
            'password' => 'CorrectPass123!',
        ]);

        $component = Livewire::test(Login::class);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $component
                ->fillForm([
                    'email' => $staff->email,
                    'password' => 'WrongPassword!',
                ])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }

        // 6th attempt is blocked by rate limiting even with the correct password
        $component
            ->fillForm([
                'email' => $staff->email,
                'password' => 'CorrectPass123!',
            ])
            ->call('authenticate')
            ->assertNotified();

        $this->assertGuest();
    }

    public function test_livewire_temporary_upload_limits_enforce_2mb_and_image_mimes(): void
    {
        $rules = config('livewire.temporary_file_upload.rules');

        $this->assertIsArray($rules);
        $this->assertContains('max:2048', $rules);
        $this->assertContains('mimes:jpg,jpeg,png,webp', $rules);
    }

    public function test_custom_404_error_page_renders_branded_view_with_menu_link(): void
    {
        $response = $this->get('/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertSee('Error 404');
        $response->assertSee('Page Not Found');
        $response->assertSee('View Menu');
        $response->assertSee(url('/menu'), false);
    }

    public function test_custom_403_error_page_renders_branded_view_for_non_staff(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin');

        $response->assertForbidden();
        $response->assertSee('Error 403');
        $response->assertSee('Access Restricted');
        $response->assertSee('View Menu');
    }

    public function test_custom_500_and_503_error_views_render_cleanly(): void
    {
        $html500 = view('errors.500')->render();
        $html503 = view('errors.503')->render();

        $this->assertStringContainsString('Error 500', $html500);
        $this->assertStringContainsString('Something Went Wrong', $html500);

        $this->assertStringContainsString('Error 503', $html503);
        $this->assertStringContainsString('Temporarily Unavailable', $html503);
    }

    public function test_public_menu_has_no_n_plus_one_queries_and_no_stale_cache_headers(): void
    {
        $this->seed(MenuSeeder::class);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->get('/menu');

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertLessThanOrEqual(2, count($queries), 'Expected at most 2 SQL queries for /menu (categories + eager-loaded items).');
        $response->assertDontSee('app.js');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringNotContainsString('max-age=3600', $cacheControl);
    }
}
