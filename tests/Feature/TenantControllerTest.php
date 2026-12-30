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
            'id_number' => '12345678',
            'phone' => '+254700123456',
            'move_in_date' => '2026-11-01',
            'deposit_amount' => 6000,
            'deposit_paid_at' => '2026-10-30',
            'deposit_method' => 'mpesa',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tenants', ['room_id' => $room->id, 'name' => 'Amina Wanjiku', 'id_number' => '12345678', 'deposit_amount' => 6000, 'deposit_method' => 'mpesa']);
        $this->assertSame('2026-10-30', Tenant::firstOrFail()->deposit_paid_at->toDateString());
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
            'id_number' => $tenant->id_number,
            'phone' => '0700000000',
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

    public function test_tenant_id_number_is_required(): void
    {
        $room = Room::factory()->create();

        $this->actingAs(User::factory()->create())->from('/tenants')->post('/tenants', [
            'room_id' => $room->id,
            'name' => 'Amina Wanjiku',
        ])->assertSessionHasErrors('id_number');

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_duplicate_tenant_id_number_is_rejected(): void
    {
        $occupiedRoom = Room::factory()->create();
        Tenant::factory()->for($occupiedRoom)->create(['id_number' => '12345678']);
        $availableRoom = Room::factory()->create();

        $this->actingAs(User::factory()->create())->from('/tenants')->post('/tenants', [
            'room_id' => $availableRoom->id,
            'name' => 'Another Tenant',
            'id_number' => '12345678',
        ])->assertSessionHasErrors('id_number');

        $this->assertDatabaseCount('tenants', 1);
    }

    public function test_move_in_is_rejected_when_deposit_is_not_one_month_of_rent(): void
    {
        $room = Room::factory()->create(['monthly_rent' => 6000]);

        $this->actingAs(User::factory()->create())->from('/tenants')->post('/tenants', [
            'room_id' => $room->id,
            'name' => 'Amina Wanjiku',
            'id_number' => '12345678',
            'move_in_date' => '2026-12-10',
            'deposit_amount' => 5000,
            'deposit_paid_at' => '2026-12-09',
            'deposit_method' => 'cash',
        ])->assertSessionHasErrors('deposit_amount');

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_move_in_is_rejected_when_deposit_was_paid_after_move_in(): void
    {
        $room = Room::factory()->create(['monthly_rent' => 6000]);

        $this->actingAs(User::factory()->create())->from('/tenants')->post('/tenants', [
            'room_id' => $room->id,
            'name' => 'Amina Wanjiku',
            'id_number' => '12345678',
            'move_in_date' => '2026-12-10',
            'deposit_amount' => 6000,
            'deposit_paid_at' => '2026-12-11',
            'deposit_method' => 'cash',
        ])->assertSessionHasErrors('deposit_paid_at');

        $this->assertDatabaseCount('tenants', 0);
    }
}
