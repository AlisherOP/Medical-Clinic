<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_users_page(): void
    {
        $response = $this->get('/users');

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_staff_can_view_users_page(): void
    {
        $staff = User::factory()->create([
            'role' => 'admin',
            'first_name' => 'Receptionist',
            'last_name' => 'One',
        ]);

        $patientUser = User::factory()->create([
            'role' => 'patient',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@test.com',
        ]);
        Patient::factory()->create([
            'user_id' => $patientUser->id,
            'mrn' => 'MRN-999888',
        ]);

        $response = $this->actingAs($staff)->get('/users');

        $response->assertOk();
        $response->assertSee('Traffic &amp; Web Entry Log', false);
        $response->assertSee('John Doe');
        $response->assertSee('john.doe@test.com');
        $response->assertSee('MRN-999888');
    }

    public function test_users_can_be_filtered_by_role(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'first_name' => 'Alice',
            'last_name' => 'Smith',
        ]);
        $patient = User::factory()->create([
            'role' => 'patient',
            'first_name' => 'Bob',
            'last_name' => 'Jones',
        ]);

        $resStaff = $this->actingAs($staff)->get('/users?role=doctor');
        $resStaff->assertOk();
        $resStaff->assertSee('Alice Smith');
        $resStaff->assertDontSee('Bob Jones');

        $resPatient = $this->actingAs($staff)->get('/users?role=patient');
        $resPatient->assertOk();
        $resPatient->assertSee('Bob Jones');
        $resPatient->assertDontSee('Alice Smith');
    }

    public function test_users_can_be_searched(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'first_name' => 'UniqueSearchableFirstName',
            'last_name' => 'Person',
            'email' => 'unique@person.test',
        ]);
        User::factory()->create([
            'first_name' => 'Other',
            'last_name' => 'Unrelated',
            'email' => 'other@person.test',
        ]);

        $response = $this->actingAs($staff)->get('/users?search=UniqueSearchableFirstName');

        $response->assertOk();
        $response->assertSee('UniqueSearchableFirstName');
        $response->assertDontSee('Other Unrelated');
    }

    public function test_non_admin_staff_cannot_view_users_page(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($receptionist)->get('/users')->assertForbidden();
    }
}
