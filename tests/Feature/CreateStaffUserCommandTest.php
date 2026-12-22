<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateStaffUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_create_command_creates_authorised_staff_user(): void
    {
        $this->artisan('staff:create')
            ->expectsQuestion('Staff name', 'Alice Uwase')
            ->expectsQuestion('Staff email', 'alice@amahoro.test')
            ->expectsQuestion('Password (minimum 8 characters)', 'SecretPass123!')
            ->expectsQuestion('Confirm password', 'SecretPass123!')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'alice@amahoro.test')->first();

        $this->assertNotNull($user);
        $this->assertSame('Alice Uwase', $user->name);
        $this->assertTrue($user->is_staff);
        $this->assertTrue(Hash::check('SecretPass123!', $user->password));
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_non_staff_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->is_staff);
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_staff_create_command_rejects_mismatched_passwords(): void
    {
        $this->artisan('staff:create', [
            '--name' => 'Bob',
            '--email' => 'bob@amahoro.test',
        ])
            ->expectsQuestion('Password (minimum 8 characters)', 'SecretPass123!')
            ->expectsQuestion('Confirm password', 'DifferentPass123!')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'bob@amahoro.test']);
    }

    public function test_staff_create_command_rejects_duplicate_email(): void
    {
        User::factory()->staff()->create(['email' => 'existing@amahoro.test']);

        $this->artisan('staff:create', [
            '--name' => 'Duplicate',
            '--email' => 'existing@amahoro.test',
        ])
            ->expectsQuestion('Password (minimum 8 characters)', 'SecretPass123!')
            ->expectsQuestion('Confirm password', 'SecretPass123!')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->where('email', 'existing@amahoro.test')->count());
    }
}
