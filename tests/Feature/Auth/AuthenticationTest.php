<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Nama pengguna');
    }

    public function test_users_sign_in_with_their_username(): void
    {
        $user = User::factory()->create(['username' => 'kasir1']);

        $this->post('/login', ['username' => 'Kasir1 ', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_does_not_sign_in(): void
    {
        User::factory()->create(['username' => 'kasir1']);

        $this->post('/login', ['username' => 'kasir1', 'password' => 'wrong-password'])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_sign_in(): void
    {
        User::factory()->create(['username' => 'kasir1', 'is_active' => false]);

        $this->post('/login', ['username' => 'kasir1', 'password' => 'password'])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_there_is_no_public_sign_up(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
