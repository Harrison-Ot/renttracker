<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_and_save_the_default_rent_due_day(): void
    {
        $owner = User::factory()->create();
        $rooms = Room::factory()->count(2)->create();

        $this->actingAs($owner)->get('/settings')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('settings.default_due_day', 5)
            ->has('rooms', 2));

        $this->actingAs($owner)->patch('/settings', ['default_due_day' => 12])->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => 'default_due_day', 'value' => '12']);
        $this->assertDatabaseHas('rooms', ['id' => $rooms[0]->id, 'due_day' => 12]);
    }

    public function test_default_due_day_must_be_between_one_and_twenty_eight(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->from('/settings')->patch('/settings', ['default_due_day' => 31])
            ->assertSessionHasErrors(['default_due_day']);
        $this->assertDatabaseCount('settings', 0);
    }
}
