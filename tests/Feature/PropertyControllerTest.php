<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropertyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_before_viewing_properties(): void
    {
        $this->get('/properties')->assertRedirectToRoute('login');
    }

    public function test_owner_can_manage_rent_and_room_type(): void
    {
        $owner = User::factory()->create();
        $room = Room::factory()->create(['status' => 'vacant']);

        $this->actingAs($owner)->get('/properties')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Properties')->has('rooms', 1));
        $this->actingAs($owner)->patch("/properties/{$room->id}", [
            'type' => '2_bedroom',
            'monthly_rent' => 8500,
            'status' => 'vacant',
        ])->assertRedirect();

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'type' => '2_bedroom', 'monthly_rent' => 8500, 'status' => 'vacant']);
    }

    public function test_room_with_active_tenant_cannot_be_marked_vacant(): void
    {
        $owner = User::factory()->create();
        $room = Room::factory()->create(['status' => 'occupied']);
        Tenant::factory()->for($room)->create();

        $this->actingAs($owner)->patch("/properties/{$room->id}", [
            'type' => 'bedsitter',
            'monthly_rent' => 6000,
            'status' => 'vacant',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'occupied']);
    }
}
