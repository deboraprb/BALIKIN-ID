<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_show_google_sign_in_button(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee(route('auth.google.redirect'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertSee(route('auth.google.redirect'), false);
    }

    public function test_google_redirect_fails_gracefully_when_credentials_are_missing(): void
    {
        config()->set('services.google.client_id', '');
        config()->set('services.google.client_secret', '');

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_google_redirect_sends_user_to_google_oauth_with_state(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');
        config()->set('services.google.redirect', 'http://localhost:8000/auth/google/callback');

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id=test-client-id', $location);
        $this->assertNotEmpty(session('google_oauth_state'));
    }

    public function test_google_callback_creates_and_authenticates_new_user(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-access-token',
                'token_type' => 'Bearer',
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-12345',
                'email' => 'rina.google@example.com',
                'email_verified' => true,
                'name' => 'Rina Kartika',
                'picture' => 'https://lh3.googleusercontent.com/a/example',
            ], 200),
        ]);

        $response = $this->withSession(['google_oauth_state' => 'valid-state-token'])
            ->get(route('auth.google.callback', [
                'state' => 'valid-state-token',
                'code' => 'auth-code-xyz',
            ]));

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'rina.google@example.com',
            'google_id' => 'google-sub-12345',
            'name' => 'Rina Kartika',
        ]);
    }

    public function test_google_callback_links_existing_account_by_email(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        $existing = User::factory()->create([
            'email' => 'existing@example.com',
            'name' => 'Pengguna Lama',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-999',
                'email' => 'existing@example.com',
                'email_verified' => true,
                'name' => 'Pengguna Lama',
            ], 200),
        ]);

        $this->withSession(['google_oauth_state' => 'valid-state-2'])
            ->get(route('auth.google.callback', [
                'state' => 'valid-state-2',
                'code' => 'auth-code-999',
            ]))
            ->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($existing->fresh());
        $this->assertSame('google-sub-999', $existing->fresh()->google_id);
    }

    public function test_google_callback_rejects_suspended_account(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        $suspended = User::factory()->create([
            'email' => 'blocked@example.com',
            'google_id' => 'google-sub-blocked',
        ]);
        $suspended->status = UserStatus::SUSPENDED;
        $suspended->save();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-blocked',
                'email' => 'blocked@example.com',
                'email_verified' => true,
                'name' => 'Akun Nonaktif',
            ], 200),
        ]);

        $this->withSession(['google_oauth_state' => 'valid-state-3'])
            ->get(route('auth.google.callback', [
                'state' => 'valid-state-3',
                'code' => 'auth-code-blocked',
            ]))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }
}
