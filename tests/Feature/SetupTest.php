<?php

namespace Tests\Feature;

use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Tests\TestCase;

class SetupTest extends TestCase
{
    public function test_admin_panel_redirects_guests_to_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
    }

    public function test_admin_login_page_loads(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertSee('Sign in');
    }

    public function test_simple_qrcode_generates_svg(): void
    {
        $svg = (string) QrCode::format('svg')->size(200)->generate('https://example.test/menu');

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }

    public function test_mariadb_connection_is_configured(): void
    {
        $this->assertSame('mariadb', config('database.connections.mariadb.driver'));
    }
}
