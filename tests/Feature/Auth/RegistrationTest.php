<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_the_app_waits_for_a_verified_email(): void
    {
        $this->actingAs(User::factory()->unverified()->create());

        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->get('/invoices')->assertRedirect(route('verification.notice'));
        $this->get('/profile')->assertOk();
    }

    public function test_accounts_cannot_be_created_in_bulk(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/register')->assertSessionHasErrors('name');
        }

        $this->post('/register')->assertSessionHasErrors(['email' => __('messages.too_many_registrations')]);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
