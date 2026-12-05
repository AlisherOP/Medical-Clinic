<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_reports_and_export(): void
    {
        $this->get('/reports')->assertRedirect(route('login'));
        $this->get('/reports/export')->assertRedirect(route('login'));
    }

    public function test_reports_page_calculates_doctor_workload_and_filters_date_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = Patient::factory()->create();
        $doctorUser = User::factory()->create([
            'role' => 'doctor',
            'first_name' => 'Marcus',
            'last_name' => 'Welby',
        ]);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(2)->setHour(9)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'completed',
        ]);
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(2)->setHour(10)->setMinute(0)->setSecond(0),
            'queue_number' => 2,
            'status' => 'waiting',
        ]);
        // Outside requested window
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(45)->setHour(12)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'cancelled',
        ]);

        $from = now()->subDays(5)->toDateString();
        $to = now()->toDateString();

        $response = $this->actingAs($admin)->get("/reports?from={$from}&to={$to}");

        $response->assertOk();
        $response->assertSee('Dr. Marcus Welby');
        $response->assertViewHas('totalAppointments', 2);
        $response->assertViewHas('completedCount', 1);
        $response->assertViewHas('pendingCount', 1);
        $response->assertViewHas('cancelledCount', 0);
        $response->assertViewHas('completionRate', 50.0);
    }

    public function test_reports_export_streams_valid_csv_with_appointments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patientUser = User::factory()->create([
            'role' => 'patient',
            'first_name' => 'Clara',
            'last_name' => 'Oswald',
        ]);
        $patient = Patient::factory()->create(['user_id' => $patientUser->id]);
        $doctor = Doctor::factory()->create();

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDay()->setHour(14)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'completed',
        ]);

        $from = now()->subDays(3)->toDateString();
        $to = now()->toDateString();

        $response = $this->actingAs($admin)->get("/reports/export?from={$from}&to={$to}");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('QMS Clinical Operations Summary Report', $csv);
        $this->assertStringContainsString('Clara Oswald', $csv);
        $this->assertStringContainsString('Completed', $csv);
    }
}
