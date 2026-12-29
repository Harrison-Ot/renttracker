<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_sign_in_and_protected_routes_require_authentication(): void
    {
        $user = User::factory()->create(['email' => 'james@example.test', 'password' => 'correct-password']);

        $this->get('/dashboard')->assertRedirectToRoute('login');
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
    }

    public function test_invalid_credentials_are_rejected_without_signing_in(): void
    {
        User::factory()->create(['email' => 'james@example.test', 'password' => 'correct-password']);

        $this->from('/login')->post('/login', ['email' => 'james@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirectToRoute('dashboard');
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirectToRoute('login');
    }

    public function test_owner_seeder_creates_the_james_odhiambo_account(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseHas('users', ['name' => 'James Odhiambo', 'email' => 'james.odhiambo@example.com']);
        $this->post('/login', ['email' => 'james.odhiambo@example.com', 'password' => 'Rentwise2026!'])->assertRedirectToRoute('dashboard');
    }
}
