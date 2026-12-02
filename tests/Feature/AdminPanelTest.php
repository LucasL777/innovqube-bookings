<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_client_cannot_access_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_a_guest_is_redirected_to_the_panel_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_an_admin_can_access_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk();
    }

    public function test_the_admin_link_is_only_visible_for_administrators(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('properties.index'))
            ->assertSee('Administration');

        $this->actingAs(User::factory()->create())
            ->get(route('properties.index'))
            ->assertDontSee('Administration');
    }

    public function test_an_admin_can_browse_properties_and_bookings(): void
    {
        $property = Property::factory()->create(['name' => 'Chalet de test']);
        Booking::factory()->for($property)->create();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/properties')
            ->assertOk()
            ->assertSee('Chalet de test');

        $this->actingAs($admin)
            ->get('/admin/bookings')
            ->assertOk();
    }
}
