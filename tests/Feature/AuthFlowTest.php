<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_in_indonesian(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke Akun')
            ->assertSee('Selamat Datang Kembali');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat Akun Baru')
            ->assertSee('Daftar Sekarang');
    }

    public function test_user_can_register_and_access_dashboard_and_profile(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirectToRoute('user.dashboard');
        $this->assertAuthenticated();

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Halo, Siti Aminah')
            ->assertSee('Dasbor');

        $this->get(route('user.profile'))
            ->assertOk()
            ->assertSee('Informasi Profil')
            ->assertSee('Kembali ke Dasbor');
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'admin12345',
        ]);
        $admin->role = UserRole::ADMIN;
        $admin->save();

        $response = $this->post(route('login'), [
            'email' => 'admin@example.com',
            'password' => 'admin12345',
        ]);

        $response->assertRedirect('/admin/dashboard');
    }

    public function test_user_can_register_and_login_using_username_or_email(): void
    {
        $registerResponse = $this->post(route('register'), [
            'name' => 'Budi Santoso',
            'username' => 'Budi_Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $registerResponse->assertRedirectToRoute('user.dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'username' => 'budi_santoso',
        ]);

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        // Login with username (case-insensitive)
        $this->post(route('login'), [
            'login' => 'Budi_Santoso',
            'password' => 'rahasia123',
        ])->assertRedirectToRoute('user.dashboard');
        $this->assertAuthenticated();

        $this->post(route('logout'));

        // Login with email via login field
        $this->post(route('login'), [
            'login' => 'budi@example.com',
            'password' => 'rahasia123',
        ])->assertRedirectToRoute('user.dashboard');
        $this->assertAuthenticated();
    }
}
