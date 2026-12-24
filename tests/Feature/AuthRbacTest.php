<?php

/**
 * Feature tests for session authentication and strict RBAC checks.
 *
 * @category Test
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that guest (fan) users get 401 on protected API routes.
     */
    public function test_guest_gets_401_on_protected_api_routes(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);

        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->getJson('/api/rbac/admin-only')->assertStatus(401);
        $this->getJson('/api/rbac/coach-area')->assertStatus(401);
        $this->getJson('/api/rbac/player-area')->assertStatus(401);
    }

    /**
     * Test session login and logout flow.
     */
    public function test_user_can_login_and_logout_with_session(): void
    {
        $user = User::create([
            'name' => 'Coach Demo',
            'email' => 'coach@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'coach',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.role', 'coach');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * Test invalid password and inactive account fail with 401.
     */
    public function test_invalid_or_inactive_login_returns_401(): void
    {
        User::create([
            'name' => 'Inactive Player',
            'email' => 'inactive@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'player',
            'is_active' => false,
        ]);

        $this->postJson('/login', [
            'email' => 'inactive@example.com',
            'password' => 'secret123',
        ])->assertStatus(401);

        $this->postJson('/login', [
            'email' => 'inactive@example.com',
            'password' => 'wrongpass',
        ])->assertStatus(401);
    }

    /**
     * Test strict 403 role isolation for Admin, Coach, and Player.
     */
    public function test_strict_role_isolation_returns_403(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('pass1234'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $coach = User::create([
            'name' => 'Coach User',
            'email' => 'coach2@example.com',
            'password' => Hash::make('pass1234'),
            'role' => 'coach',
            'is_active' => true,
        ]);

        $player = User::create([
            'name' => 'Player User',
            'email' => 'player@example.com',
            'password' => Hash::make('pass1234'),
            'role' => 'player',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->getJson('/api/rbac/admin-only')->assertOk();
        $this->actingAs($admin)->getJson('/api/rbac/coach-area')->assertOk();
        $this->actingAs($admin)->getJson('/api/rbac/player-area')->assertStatus(403);

        $this->actingAs($coach)->getJson('/api/rbac/admin-only')->assertStatus(403);
        $this->actingAs($coach)->getJson('/api/rbac/coach-area')->assertOk();
        $this->actingAs($coach)->getJson('/api/rbac/player-area')->assertStatus(403);

        $this->actingAs($player)->getJson('/api/rbac/admin-only')->assertStatus(403);
        $this->actingAs($player)->getJson('/api/rbac/coach-area')->assertStatus(403);
        $this->actingAs($player)->getJson('/api/rbac/player-area')->assertOk();
    }
}
