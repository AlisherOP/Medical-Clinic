<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_doctors_page(): void
    {
        $response = $this->get('/doctors');

        $response->assertRedirect(route('login'));
    }

    public function test_non_doctor_staff_sees_clinic_doctors_directory(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);
        $department = Department::factory()->create(['name' => 'Cardiology']);
        $doctorUser = User::factory()->create([
            'role' => 'doctor',
            'first_name' => 'Sarah',
            'last_name' => 'Connor',
        ]);
        $doctor = Doctor::factory()->create([
            'user_id' => $doctorUser->id,
            'department_id' => $department->id,
        ]);

        $response = $this->actingAs($receptionist)->get('/doctors');

        $response->assertOk();
        $response->assertSee('Clinic Doctors Directory');
        $response->assertSee('Dr. Sarah Connor');
        $response->assertSee('Cardiology');
    }

    public function test_doctor_user_sees_doctor_workspace_dashboard(): void
    {
        $doctorUser = User::factory()->create([
            'role' => 'doctor',
            'first_name' => 'Gregory',
            'last_name' => 'House',
        ]);
        $doctor = Doctor::factory()->create([
            'user_id' => $doctorUser->id,
        ]);

        $patient = Patient::factory()->create();
        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'waiting',
            ]);

        $response = $this->actingAs($doctorUser)->get('/doctors');

        $response->assertOk();
        $response->assertSee('Attending Physician Workspace');
        $response->assertSee('Dr. Gregory House');
        $response->assertSee($patient->user->first_name);
        $response->assertSee('waiting');
    }
}
