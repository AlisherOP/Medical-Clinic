<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_traffic_volume_insights_and_status_breakdowns(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->setHour(10)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'waiting',
        ]);
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->setHour(10)->setMinute(30)->setSecond(0),
            'queue_number' => 2,
            'status' => 'completed',
        ]);
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->setHour(21)->setMinute(0)->setSecond(0),
            'queue_number' => 3,
            'status' => 'in_progress',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Traffic Volume');
        $response->assertSee('Peak: 10:00 (2)');
        $response->assertSee('3 Visits');
        $response->assertSee('Patient Status');
        $response->assertSee('Recent Appointments');
        $response->assertSee($patient->user->first_name);
        $response->assertViewHas('trafficInsights', [
            'peak_hour' => '10:00',
            'peak_count' => 2,
            'avg_per_slot' => 0.3,
        ]);
        $response->assertViewHas('pendingAppointments', 2);
        $response->assertViewHas('completedAppointments', 1);
    }

    public function test_dashboard_date_filter_scopes_appointments_and_swaps_reversed_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(10)->setHour(9)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'completed',
        ]);
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->setHour(11)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'scheduled',
        ]);

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Pass reversed dates (from > to) to verify automatic normalization
        $response = $this->actingAs($admin)->get("/dashboard?from={$today}&to={$yesterday}");

        $response->assertOk();
        $response->assertSee('Active Filters Applied');
        $response->assertViewHas('activeAppointments', 1);
        $response->assertViewHas('completedAppointments', 0);
    }

    public function test_dashboard_exports_filtered_csv_report(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'first_name' => 'Clinic',
            'last_name' => 'Admin',
            'email' => 'clinic.admin@test.local',
        ]);
        User::factory()->create([
            'role' => 'patient',
            'first_name' => 'Visible',
            'last_name' => 'Patient',
            'email' => 'visible.patient@test.local',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard/export?role=patient');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('QMS Clinical Operations Report', $csv);
        $this->assertStringContainsString('visible.patient@test.local', $csv);
        $this->assertStringNotContainsString('clinic.admin@test.local', $csv);
    }
}
