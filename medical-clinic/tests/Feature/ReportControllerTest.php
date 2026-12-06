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

    public function test_reports_page_redirects_to_merged_analytics_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/reports')->assertRedirect(route('analytics.index'));
    }

    public function test_analytics_report_log_only_lists_appointments_in_window(): void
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
        // Outside the 7 day window
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(45)->setHour(12)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($admin)->get('/analytics?days=7');

        $response->assertOk();
        $response->assertSee('Dr. Marcus Welby');
        $response->assertViewHas('reportAppointments', fn ($appointments) => $appointments->count() === 2);
        $response->assertViewHas('exportFrom', now()->subDays(6)->toDateString());
        $response->assertViewHas('exportTo', now()->toDateString());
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
