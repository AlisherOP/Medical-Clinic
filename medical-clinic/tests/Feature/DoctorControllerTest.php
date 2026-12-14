<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Prescription;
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

    public function test_non_admin_staff_cannot_open_clinic_doctors_directory(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $this->actingAs($receptionist)->get('/doctors')->assertForbidden();
    }

    public function test_staff_named_like_a_team_member_cannot_open_doctors_directory(): void
    {
        $impostor = User::factory()->create([
            'role' => 'cashier',
            'first_name' => 'Aslan',
            'last_name' => 'Rahmatuloev',
        ]);
        $doctor = Doctor::factory()->create();

        $this->actingAs($impostor)->get('/doctors')->assertForbidden();
        $this->actingAs($impostor)->get(route('doctors.show', $doctor))->assertForbidden();
    }

    public function test_doctor_without_profile_gets_clear_forbidden_message(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);

        $this->actingAs($doctorUser)->get('/doctors')
            ->assertForbidden()
            ->assertSee('Your doctor profile has not been set up yet');
    }

    public function test_admin_sees_clinic_doctors_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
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

        $response = $this->actingAs($admin)->get('/doctors');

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

    public function test_doctor_can_only_complete_appointments_on_the_lobby_display(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        $patient = Patient::factory()->create();

        Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->addDay(),
                'status' => 'scheduled',
            ]);

        $todayAppointment = Appointment::factory()
            ->for(Patient::factory())
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'waiting',
            ]);

        $response = $this->actingAs($doctorUser)->get('/doctors');

        $response->assertOk();
        $response->assertSee('Only appointments currently showing on the Lobby TV Display can be completed.');
        $response->assertSee("openCompleteAppointmentModal({$todayAppointment->id}", false);
    }

    public function test_completed_appointments_are_listed_with_links_to_consultation_record(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        $patient = Patient::factory()->create();
        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'completed',
                'diagnosis' => 'Acute bronchitis',
                'notes' => 'Rest and hydration advised.',
            ]);

        Prescription::factory()->for($appointment)->create([
            'notes' => 'Amoxicillin 500mg twice daily for 7 days',
        ]);

        $response = $this->actingAs($doctorUser)->get('/doctors');

        $response->assertOk();
        $response->assertSee('My Completed Appointments');
        $response->assertSee($patient->user->full_name);
        $response->assertSee('Acute bronchitis');
        $response->assertSee('Amoxicillin 500mg twice daily for 7 days');
        $response->assertSee(route('doctors.appointments.show', [$doctor, $appointment]), false);
    }

    public function test_doctor_can_open_completed_consultation_record(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        $patient = Patient::factory()->create();
        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'completed',
                'diagnosis' => 'Acute bronchitis',
                'notes' => 'Rest and hydration advised.',
            ]);

        Prescription::factory()->for($appointment)->create([
            'notes' => 'Amoxicillin 500mg twice daily for 7 days',
        ]);

        $response = $this->actingAs($doctorUser)->get(route('doctors.appointments.show', [$doctor, $appointment]));

        $response->assertOk();
        $response->assertSee('Consultation Record');
        $response->assertSee('Patient Appointment History');
        $response->assertSee('Acute bronchitis');
        $response->assertSee('Amoxicillin 500mg twice daily for 7 days');
        $response->assertSee($patient->user->full_name);
    }

    public function test_consultation_record_cannot_be_opened_for_non_completed_appointment(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        $appointment = Appointment::factory()
            ->for(Patient::factory())
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'waiting',
            ]);

        $response = $this->actingAs($doctorUser)->get(route('doctors.appointments.show', [$doctor, $appointment]));

        $response->assertNotFound();
    }

    public function test_consultation_record_renders_patient_history_when_no_prescription_exists(): void
    {
        $doctor = Doctor::factory()->create();
        $appointment = Appointment::factory()
            ->for(Patient::factory())
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'completed',
            ]);

        $response = $this->actingAs($doctor->user)->get(route('doctors.appointments.show', [$doctor, $appointment]));

        $response->assertOk();
        $response->assertSee('Patient Appointment History');
        $response->assertDontSee('Amoxicillin');
    }

    public function test_consultation_record_shows_the_patients_full_appointment_history(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        $patient = Patient::factory()->create();
        $otherPatient = Patient::factory()->create();

        $previousVisit = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->subMonth(),
                'status' => 'completed',
                'diagnosis' => 'Seasonal influenza',
                'notes' => 'Advised rest and fluids.',
            ]);

        Prescription::factory()->for($previousVisit)->create([
            'notes' => 'Oseltamivir 75mg twice daily for 5 days',
        ]);

        $currentVisit = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'completed',
                'diagnosis' => 'Acute bronchitis',
            ]);

        Appointment::factory()
            ->for($otherPatient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->subWeek(),
                'status' => 'completed',
                'diagnosis' => 'Unrelated patient diagnosis',
            ]);

        $response = $this->actingAs($doctorUser)->get(route('doctors.appointments.show', [$doctor, $currentVisit]));

        $response->assertOk();
        $response->assertSee('Patient Appointment History');
        $response->assertSee('Seasonal influenza');
        $response->assertSee('Advised rest and fluids.');
        $response->assertSee('Appointment Details');
        $response->assertSee('Oseltamivir 75mg twice daily for 5 days');
        $response->assertDontSee('Unrelated patient diagnosis');
    }
}
