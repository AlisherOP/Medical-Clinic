<?php

namespace Tests\Feature;

use App\Models\Doctor;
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
        $user = Doctor::factory()->create()->user;

        $this->actingAs($user)->get('/')->assertRedirect(route('doctors.index'));
        $this->actingAs($user)->get('/doctors')->assertOk();
        $this->actingAs($user)->get('/appointments')->assertOk();
        $this->actingAs($user)->get('/operations')->assertOk();
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_register(): void
    {
        $user = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($user)->get('/login')->assertRedirect(route('appointments.index'));
        $this->actingAs($user)->get('/register')->assertRedirect(route('appointments.index'));
    }

    public function test_dashboard_and_its_export_are_admin_only(): void
    {
        $doctor = Doctor::factory()->create()->user;
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($doctor)->get('/dashboard')->assertForbidden();
        $this->actingAs($doctor)->get('/dashboard/export')->assertForbidden();

        $this->actingAs($admin)->get('/')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/dashboard/export')->assertOk();
    }

    public function test_lobby_back_button_never_points_at_the_login_page(): void
    {
        $nurse = User::factory()->create(['role' => 'nurse']);

        $response = $this->actingAs($nurse)
            ->from(route('login'))
            ->get(route('appointments.index'));

        $response->assertOk();
        $response->assertSee('const fallbackBackUrl = '.json_encode(route('operations.index')), false);
    }
}
