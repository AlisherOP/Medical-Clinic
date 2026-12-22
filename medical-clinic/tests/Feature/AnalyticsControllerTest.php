<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_analytics_page(): void
    {
        $this->get('/analytics')->assertRedirect(route('login'));
    }

    public function test_analytics_computes_visit_metrics_and_top_doctors_for_selected_window(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = Patient::factory()->create();
        $doctorUser = User::factory()->create([
            'role' => 'doctor',
            'first_name' => 'Elena',
            'last_name' => 'Vance',
        ]);
        $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id]);

        // Inside 7-day window
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(2)->setHour(10)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'completed',
        ]);
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(2)->setHour(11)->setMinute(0)->setSecond(0),
            'queue_number' => 2,
            'status' => 'cancelled',
        ]);

        // Outside 7-day window, inside 30-day window
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->subDays(20)->setHour(14)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'completed',
        ]);

        $res7 = $this->actingAs($admin)->get('/analytics?days=7');
        $res7->assertOk();
        $res7->assertSee('Dr. Elena Vance');
        $res7->assertViewHas('days', 7);
        $res7->assertViewHas('totalVisits', 2);
        $res7->assertViewHas('completedCount', 1);
        $res7->assertViewHas('cancelledCount', 1);
        $res7->assertViewHas('completionRate', 50.0);

        $res30 = $this->actingAs($admin)->get('/analytics?days=30');
        $res30->assertOk();
        $res30->assertViewHas('days', 30);
        $res30->assertViewHas('totalVisits', 3);
        $res30->assertViewHas('completedCount', 2);
    }

    public function test_analytics_thirty_day_trend_labels_are_day_numbers_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $res30 = $this->actingAs($admin)->get('/analytics?days=30');
        $res30->assertOk();

        $series30 = $res30->viewData('dailySeries');
        $this->assertCount(30, $series30);
        foreach ($series30 as $point) {
            $this->assertMatchesRegularExpression('/^\d{1,2}$/', $point['label']);
            $this->assertNotSame('', $point['label']);
        }

        $res14 = $this->actingAs($admin)->get('/analytics?days=14');
        $res14->assertOk();

        $series14 = $res14->viewData('dailySeries');
        $this->assertCount(14, $series14);
        foreach ($series14 as $point) {
            $this->assertMatchesRegularExpression('/^[A-Z][a-z]{2} \d{2}$/', $point['label']);
        }
    }

    public function test_analytics_defaults_invalid_days_parameter_to_fourteen(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/analytics?days=999');

        $response->assertOk();
        $response->assertViewHas('days', 14);
    }
}
