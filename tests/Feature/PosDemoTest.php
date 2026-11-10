<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The demo command wipes the database, so it must never run on a real business. */
class PosDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_a_database_with_a_real_business(): void
    {
        User::factory()->create(['outlet_id' => Outlet::create(['name' => 'Toko Asli'])->id]);
        $this->artisan('pos:demo', ['--days' => 1])->expectsOutputToContain('berisi data usaha sungguhan')->assertFailed();
        $this->artisan('pos:demo', ['--reset' => true])->expectsOutputToContain('berisi data usaha sungguhan')->assertFailed();
        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('outlets', ['name' => 'Toko Asli']);
    }

    public function test_login_page_shows_demo_accounts_only_on_a_demo_database(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('Mode demo');
        \App\Models\Setting::put(['demo' => '1', 'demo_password' => 'demo1234']);
        $this->get(route('login'))->assertOk()->assertSee('Mode demo')->assertSee('demo1234');
    }
}
