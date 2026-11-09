<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->create())->get('/profil')->assertOk();
    }

    public function test_profile_can_be_updated_without_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profil', ['name' => 'Sari', 'phone' => '0812', 'email' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $user->refresh();
        $this->assertSame('Sari', $user->name);
        $this->assertSame('0812', $user->phone);
        $this->assertNull($user->email);
    }

    public function test_users_cannot_delete_their_own_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/profil')->assertStatus(405);

        $this->assertNotNull($user->fresh());
    }
}
