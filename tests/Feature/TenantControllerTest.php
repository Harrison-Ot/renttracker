<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_be_assigned_and_room_becomes_occupied(): void
    {
        $room = Room::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post('/tenants', [
            'room_id' => $room->id,
            'name' => 'Amina Wanjiku',
            'phone' => '+254700123456',
            'email' => 'amina@example.test',
            'move_in_date' => '2026-11-01',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tenants', ['room_id' => $room->id, 'name' => 'Amina Wanjiku']);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'occupied' => true]);
    }

    public function test_second_tenant_cannot_be_assigned_to_an_occupied_room(): void
    {
        $room = Room::factory()->create();
        Tenant::factory()->for($room)->create();

        $response = $this->actingAs(User::factory()->create())->from('/tenants')->post('/tenants', ['room_id' => $room->id, 'name' => 'Second Tenant']);

        $response->assertSessionHasErrors(['room_id' => 'This room already has a tenant. Move the current tenant out first.']);
        $this->assertDatabaseCount('tenants', 1);
    }

    public function test_tenant_can_move_rooms_and_be_removed(): void
    {
        $firstRoom = Room::factory()->create();
        $secondRoom = Room::factory()->create();
        $tenant = Tenant::factory()->for($firstRoom)->create(['name' => 'Amina Wanjiku']);

        $response = $this->actingAs(User::factory()->create())->patch("/tenants/{$tenant->id}", [
            'room_id' => $secondRoom->id,
            'name' => 'Amina Wanjiku',
            'phone' => '0700000000',
            'email' => '',
            'move_in_date' => '2026-12-01',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rooms', ['id' => $firstRoom->id, 'occupied' => false]);
        $this->assertDatabaseHas('rooms', ['id' => $secondRoom->id, 'occupied' => true]);
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'room_id' => $secondRoom->id]);

        $this->actingAs(User::factory()->create())->delete("/tenants/{$tenant->id}")->assertRedirect();
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'room_id' => null]);
        $this->assertNotNull($tenant->fresh()->left_at);
        $this->assertDatabaseHas('rooms', ['id' => $secondRoom->id, 'occupied' => false]);
    }
}
