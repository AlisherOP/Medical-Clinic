<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_guests_are_redirected_to_login_from_all_protected_routes(): void
    {
        $protectedRoutes = [
            '/',
            '/dashboard',
            '/dashboard/export',
            '/doctors',
            '/users',
            '/appointments',
            '/operations',
        ];

        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_users_can_access_protected_pages(): void
    {
        $user = User::factory()->create([
            'role' => 'doctor',
        ]);

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/doctors')->assertOk();
        $this->actingAs($user)->get('/appointments')->assertOk();
        $this->actingAs($user)->get('/operations')->assertOk();
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect(route('appointments.index'));
        $this->actingAs($user)->get('/register')->assertRedirect(route('appointments.index'));
    }
}
