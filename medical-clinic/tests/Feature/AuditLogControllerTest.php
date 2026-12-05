<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_audit_logs_page(): void
    {
        $this->get('/audit-logs')->assertRedirect(route('login'));
    }

    public function test_audit_logs_aggregate_real_user_appointment_and_bed_events(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'first_name' => 'Audit',
            'last_name' => 'Reviewer',
        ]);
        $patientUser = User::factory()->create([
            'role' => 'patient',
            'first_name' => 'Rory',
            'last_name' => 'Williams',
        ]);
        $patient = Patient::factory()->create(['user_id' => $patientUser->id]);
        $doctor = Doctor::factory()->create();

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now(),
            'queue_number' => 1,
            'status' => 'completed',
        ]);

        $bed = Bed::factory()->create(['bed_number' => 'ICU-101']);
        BedAssignment::factory()->create([
            'patient_id' => $patient->id,
            'bed_id' => $bed->id,
            'admitted_at' => now(),
            'discharged_at' => null,
        ]);

        $response = $this->actingAs($admin)->get('/audit-logs');

        $response->assertOk();
        $response->assertSee('Audit Reviewer');
        $response->assertSee('Appointment Completed');
        $response->assertSee('Bed Assigned');
        $response->assertSee('ICU-101');
    }

    public function test_audit_logs_can_be_filtered_by_category_and_search(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now(),
            'queue_number' => 1,
            'status' => 'cancelled',
        ]);

        $catResponse = $this->actingAs($admin)->get('/audit-logs?category=appointments');
        $catResponse->assertOk();
        $catResponse->assertSee('Appointment Cancelled');
        $catResponse->assertDontSee('Account Registered');

        $searchResponse = $this->actingAs($admin)->get('/audit-logs?q=Cancelled');
        $searchResponse->assertOk();
        $searchResponse->assertSee('Appointment Cancelled');
    }
}
