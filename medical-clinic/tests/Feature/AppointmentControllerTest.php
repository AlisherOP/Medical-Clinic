<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'receptionist']);
        $this->actingAs($this->user);
    }

    public function test_guest_cannot_access_appointments_and_is_redirected_to_login(): void
    {
        Auth::logout();

        $response = $this->get('/appointments');

        $response->assertRedirect(route('login'));
    }

    public function test_appointments_index_page_loads_successfully(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->setHour(10)->setMinute(0)->setSecond(0),
                'status' => 'scheduled',
            ]);

        $response = $this->get('/appointments');

        $response->assertStatus(200);
        $response->assertSee('Live Appointment Queue Board');
        $response->assertSee($patient->user->last_name);
        $response->assertSee($doctor->user->last_name);
    }

    public function test_appointments_json_feed_returns_kpis_and_queue_list(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $today = now()->toDateString();

        Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->setHour(9)->setMinute(0)->setSecond(0),
                'status' => 'waiting',
                'queue_number' => 1,
            ]);

        $response = $this->getJson("/appointments?feed=1&date={$today}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'date',
            'kpis' => ['total', 'waiting', 'in_progress', 'completed', 'cancelled'],
            'appointments' => [
                '*' => [
                    'id',
                    'queue_number',
                    'patient_name',
                    'mrn',
                    'scheduled_time',
                    'doctor_name',
                    'department',
                    'consultation_room',
                    'wait_text',
                    'status',
                ],
            ],
        ]);

        $response->assertJson([
            'success' => true,
            'kpis' => [
                'total' => 1,
                'waiting' => 1,
            ],
        ]);
    }

    public function test_can_book_new_appointment_via_post(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $bookingTime = now()->addDay()->setHour(11)->setMinute(0)->setSecond(0);

        $payload = [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'type' => 'consultation',
            'scheduled_at' => $bookingTime->toDateTimeString(),
            'duration_minutes' => 20,
            'notes' => 'Patient has headache and mild fever.',
        ];

        $response = $this->postJson('/appointments', $payload);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'duration_minutes' => 20,
            'queue_number' => 1,
            'status' => 'scheduled',
        ]);
    }

    public function test_booking_overlapping_slot_fails_with_validation_error(): void
    {
        $patient1 = Patient::factory()->create();
        $patient2 = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $bookingTime = now()->addDay()->setHour(14)->setMinute(0)->setSecond(0);

        // First appointment: 14:00 - 14:30
        Appointment::factory()
            ->for($patient1)
            ->for($doctor)
            ->create([
                'scheduled_at' => $bookingTime,
                'duration_minutes' => 30,
                'status' => 'scheduled',
            ]);

        // Attempting to book at 14:15 for same doctor
        $overlapTime = (clone $bookingTime)->addMinutes(15);

        $response = $this->postJson('/appointments', [
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor->id,
            'type' => 'consultation',
            'scheduled_at' => $overlapTime->toDateTimeString(),
            'duration_minutes' => 15,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['scheduled_at']);
    }

    public function test_can_check_in_call_in_and_complete_appointment_via_patch(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now(),
                'status' => 'scheduled',
            ]);

        // 1. Check in
        $res1 = $this->patchJson("/appointments/{$appointment->id}/check-in");
        $res1->assertStatus(200);
        $this->assertEquals('waiting', $appointment->fresh()->status);

        // 2. Call in / Start consultation
        $res2 = $this->patchJson("/appointments/{$appointment->id}/start");
        $res2->assertStatus(200);
        $this->assertEquals('in_progress', $appointment->fresh()->status);

        // 3. Complete consultation with diagnosis
        $res3 = $this->patchJson("/appointments/{$appointment->id}/complete", [
            'diagnosis' => 'Acute Pharyngitis',
            'notes' => 'Gargle warm salt water, paracetamol prescribed.',
            'prescribed_medicine' => 'Paracetamol 500mg, twice daily for 5 days',
        ]);
        $res3->assertStatus(200);

        $fresh = $appointment->fresh();
        $this->assertEquals('completed', $fresh->status);
        $this->assertEquals('Acute Pharyngitis', $fresh->diagnosis);
        $this->assertEquals(
            'Paracetamol 500mg, twice daily for 5 days',
            $fresh->prescription?->notes
        );
    }

    public function test_cannot_complete_appointment_that_is_not_on_lobby_display(): void
    {
        $appointment = Appointment::factory()
            ->for(Patient::factory())
            ->for(Doctor::factory())
            ->create([
                'scheduled_at' => now()->addDay(),
                'status' => 'scheduled',
                'diagnosis' => null,
            ]);

        $response = $this->patchJson("/appointments/{$appointment->id}/complete", [
            'diagnosis' => 'Should not be saved',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);

        $fresh = $appointment->fresh();
        $this->assertSame('scheduled', $fresh->status);
        $this->assertNull($fresh->diagnosis);
    }

    public function test_can_cancel_appointment_and_records_reason(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->addDays(2),
                'status' => 'scheduled',
                'notes' => 'First visit',
            ]);

        $response = $this->patchJson("/appointments/{$appointment->id}/cancel", [
            'reason' => 'Patient called in to reschedule next week.',
        ]);

        $response->assertStatus(200);
        $fresh = $appointment->fresh();
        $this->assertEquals('cancelled', $fresh->status);
        $this->assertStringContainsString('Cancellation reason: Patient called in to reschedule next week.', $fresh->notes);
    }

    public function test_can_reschedule_appointment_and_reassign_doctor(): void
    {
        $patient = Patient::factory()->create();
        $doctor1 = Doctor::factory()->create();
        $doctor2 = Doctor::factory()->create();

        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor1)
            ->create([
                'scheduled_at' => now()->addDays(2)->setHour(10)->setMinute(0)->setSecond(0),
                'duration_minutes' => 15,
                'queue_number' => 1,
                'status' => 'scheduled',
            ]);

        $newTime = now()->addDays(3)->setHour(14)->setMinute(0)->setSecond(0);

        $response = $this->patchJson("/appointments/{$appointment->id}/reschedule", [
            'doctor_id' => $doctor2->id,
            'scheduled_at' => $newTime->toDateTimeString(),
            'duration_minutes' => 30,
            'notes' => 'Transferred to specialist doctor2',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $fresh = $appointment->fresh();
        $this->assertEquals($doctor2->id, $fresh->doctor_id);
        $this->assertEquals(30, $fresh->duration_minutes);
        $this->assertEquals($newTime->format('Y-m-d H:i:s'), $fresh->scheduled_at->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Transferred to specialist doctor2', $fresh->notes);
    }

    public function test_reschedule_prevents_overlap_for_target_doctor(): void
    {
        $patient1 = Patient::factory()->create();
        $patient2 = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        $existingTime = now()->addDays(2)->setHour(11)->setMinute(0)->setSecond(0);

        // Existing booking at 11:00 (15 mins)
        Appointment::factory()
            ->for($patient1)
            ->for($doctor)
            ->create([
                'scheduled_at' => $existingTime,
                'duration_minutes' => 15,
                'queue_number' => 1,
                'status' => 'scheduled',
            ]);

        // Second appointment originally booked for another time
        $appointmentToMove = Appointment::factory()
            ->for($patient2)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->addDays(2)->setHour(15)->setMinute(0)->setSecond(0),
                'duration_minutes' => 15,
                'queue_number' => 2,
                'status' => 'scheduled',
            ]);

        // Attempting to reschedule right over 11:00
        $response = $this->patchJson("/appointments/{$appointmentToMove->id}/reschedule", [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $existingTime->toDateTimeString(),
            'duration_minutes' => 15,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['scheduled_at']);
    }

    public function test_reschedule_to_another_doctor_takes_next_queue_number_for_that_doctor(): void
    {
        $sourceDoctor = Doctor::factory()->create();
        $targetDoctor = Doctor::factory()->create();
        $day = now()->addDay()->setTime(9, 0);

        Appointment::factory()->for(Patient::factory())->for($targetDoctor)->create([
            'scheduled_at' => $day,
            'duration_minutes' => 15,
            'queue_number' => 1,
        ]);
        Appointment::factory()->for(Patient::factory())->for($targetDoctor)->create([
            'scheduled_at' => $day->copy()->addMinutes(30),
            'duration_minutes' => 15,
            'queue_number' => 2,
        ]);
        $appointmentToMove = Appointment::factory()->for(Patient::factory())->for($sourceDoctor)->create([
            'scheduled_at' => $day,
            'duration_minutes' => 15,
            'queue_number' => 2,
        ]);

        $response = $this->patchJson("/appointments/{$appointmentToMove->id}/reschedule", [
            'doctor_id' => $targetDoctor->id,
            'scheduled_at' => $day->copy()->addHours(2)->toDateTimeString(),
        ]);

        $response->assertOk();
        $fresh = $appointmentToMove->fresh();
        $this->assertSame($targetDoctor->id, $fresh->doctor_id);
        $this->assertSame(3, $fresh->queue_number);
    }

    public function test_cannot_reschedule_appointment_in_consultation(): void
    {
        $doctor = Doctor::factory()->create();
        $appointment = Appointment::factory()->for(Patient::factory())->for($doctor)->create([
            'scheduled_at' => now(),
            'status' => 'in_progress',
        ]);

        $response = $this->patchJson("/appointments/{$appointment->id}/reschedule", [
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDay()->toDateTimeString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->assertSame('in_progress', $appointment->fresh()->status);
    }

    public function test_cannot_call_in_patient_while_doctor_is_in_another_consultation(): void
    {
        $doctor = Doctor::factory()->create();
        Appointment::factory()->for(Patient::factory())->for($doctor)->create([
            'scheduled_at' => now()->setTime(9, 0),
            'queue_number' => 1,
            'status' => 'in_progress',
        ]);
        $next = Appointment::factory()->for(Patient::factory())->for($doctor)->create([
            'scheduled_at' => now()->setTime(9, 30),
            'queue_number' => 2,
            'status' => 'waiting',
        ]);

        $response = $this->patchJson("/appointments/{$next->id}/start");

        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->assertSame('waiting', $next->fresh()->status);
    }

    public function test_completing_appointment_keeps_existing_notes(): void
    {
        $appointment = Appointment::factory()->for(Patient::factory())->for(Doctor::factory())->create([
            'scheduled_at' => now(),
            'status' => 'in_progress',
            'notes' => 'Chief complaint: sore throat.',
        ]);

        $this->patchJson("/appointments/{$appointment->id}/complete", [
            'diagnosis' => 'Pharyngitis',
            'notes' => 'Rest and fluids.',
        ])->assertOk();

        $notes = $appointment->fresh()->notes;
        $this->assertStringContainsString('Chief complaint: sore throat.', $notes);
        $this->assertStringContainsString('Consultation notes: Rest and fluids.', $notes);
    }

    public function test_invalid_date_filter_returns_validation_error_instead_of_server_error(): void
    {
        $this->getJson('/appointments?date=not-a-date')->assertStatus(422)->assertJsonValidationErrors(['date']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/users?from=abc')->assertSessionHasErrors('from');
        $this->actingAs($admin)->get('/dashboard?from=abc')->assertSessionHasErrors('from');
    }

    public function test_admin_can_access_full_appointment_management_board(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/appointments');

        $response->assertOk();
        $response->assertSee('Live Appointment Queue Board');
        $response->assertSee('Book Appointment');
    }

    public function test_non_reception_and_non_admin_roles_see_only_tv_lobby_view(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();

        Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->setHour(10)->setMinute(0)->setSecond(0),
                'queue_number' => 7,
                'status' => 'waiting',
            ]);

        foreach (['doctor', 'nurse', 'lab_technician', 'pharmacist', 'cashier', 'patient'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $response = $this->actingAs($user)->get('/appointments');

            $response->assertOk();
            $response->assertViewIs('appointments.lobby');
            $response->assertSee('Waiting Lobby Monitor');
            $response->assertSee('goBackFromLobby()');
            $response->assertSee('← Back');
            $response->assertSee($patient->user->full_name);
            $response->assertSee('#07');
            $response->assertDontSee('Live Appointment Queue Board');
            $response->assertDontSee('Book Appointment');
            $response->assertDontSee($patient->mrn);
        }
    }

    public function test_non_reception_and_non_admin_users_cannot_mutate_appointments(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();
        $appointment = Appointment::factory()
            ->for($patient)
            ->for($doctor)
            ->create([
                'scheduled_at' => now()->addHour(),
                'queue_number' => 1,
                'status' => 'scheduled',
            ]);

        $nurse = User::factory()->create(['role' => 'nurse']);

        $this->actingAs($nurse)->postJson('/appointments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'duration_minutes' => 15,
            'type' => 'consultation',
        ])->assertForbidden();

        $this->actingAs($nurse)->patchJson("/appointments/{$appointment->id}/check-in")->assertForbidden();
        $this->actingAs($nurse)->patchJson("/appointments/{$appointment->id}/start")->assertForbidden();
        $this->actingAs($nurse)->patchJson("/appointments/{$appointment->id}/complete")->assertForbidden();
        $this->actingAs($nurse)->patchJson("/appointments/{$appointment->id}/cancel")->assertForbidden();
        $this->actingAs($nurse)->patchJson("/appointments/{$appointment->id}/reschedule", [
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ])->assertForbidden();
    }

    public function test_lobby_json_feed_for_non_managers_omits_private_fields_and_inactive_visits(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->create();
        $today = now()->toDateString();

        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->setHour(9)->setMinute(0)->setSecond(0),
            'queue_number' => 1,
            'status' => 'waiting',
            'notes' => 'Confidential clinical note',
        ]);
        Appointment::factory()->for($patient)->for($doctor)->create([
            'scheduled_at' => now()->setHour(11)->setMinute(0)->setSecond(0),
            'queue_number' => 2,
            'status' => 'cancelled',
            'notes' => 'Cancellation reason: Private',
        ]);

        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $response = $this->actingAs($doctorUser)->getJson("/appointments?feed=1&date={$today}");

        $response->assertOk();
        $appointments = $response->json('appointments');
        $this->assertCount(1, $appointments);
        $this->assertEquals('waiting', $appointments[0]['status']);
        $this->assertArrayNotHasKey('mrn', $appointments[0]);
        $this->assertArrayNotHasKey('notes', $appointments[0]);
        $this->assertArrayNotHasKey('diagnosis', $appointments[0]);
        $this->assertArrayNotHasKey('cancellation_reason', $appointments[0]);
    }

    public function test_doctor_can_complete_and_cancel_their_own_appointments(): void
    {
        $doctor = Doctor::factory()->create();
        $inConsultation = Appointment::factory()->for(Patient::factory())->for($doctor)->create([
            'scheduled_at' => now(),
            'queue_number' => 1,
            'status' => 'in_progress',
        ]);
        $upcoming = Appointment::factory()->for(Patient::factory())->for($doctor)->create([
            'scheduled_at' => now()->addHour(),
            'queue_number' => 2,
            'status' => 'scheduled',
        ]);

        $this->actingAs($doctor->user)->patchJson("/appointments/{$inConsultation->id}/complete", [
            'diagnosis' => 'Seasonal allergy',
            'prescribed_medicine' => 'Cetirizine 10mg once daily',
        ])->assertOk();

        $this->actingAs($doctor->user)->patchJson("/appointments/{$upcoming->id}/cancel", [
            'reason' => 'Doctor unavailable',
        ])->assertOk();

        $this->assertSame('completed', $inConsultation->fresh()->status);
        $this->assertSame('Seasonal allergy', $inConsultation->fresh()->diagnosis);
        $this->assertSame('cancelled', $upcoming->fresh()->status);
    }

    public function test_doctor_cannot_complete_or_cancel_another_doctors_appointment(): void
    {
        $doctor = Doctor::factory()->create();
        $otherDoctorsAppointment = Appointment::factory()->for(Patient::factory())->for(Doctor::factory())->create([
            'scheduled_at' => now(),
            'queue_number' => 1,
            'status' => 'in_progress',
        ]);

        $this->actingAs($doctor->user)->patchJson("/appointments/{$otherDoctorsAppointment->id}/complete", [
            'diagnosis' => 'Should not be saved',
        ])->assertForbidden();
        $this->actingAs($doctor->user)->patchJson("/appointments/{$otherDoctorsAppointment->id}/cancel")->assertForbidden();

        $this->assertSame('in_progress', $otherDoctorsAppointment->fresh()->status);
    }

    public function test_doctor_still_cannot_book_or_call_in_patients(): void
    {
        $doctor = Doctor::factory()->create();
        $appointment = Appointment::factory()->for(Patient::factory())->for($doctor)->create([
            'scheduled_at' => now()->addHour(),
            'queue_number' => 1,
            'status' => 'waiting',
        ]);

        $this->actingAs($doctor->user)->patchJson("/appointments/{$appointment->id}/start")->assertForbidden();
        $this->actingAs($doctor->user)->postJson('/appointments', [
            'patient_id' => Patient::factory()->create()->id,
            'doctor_id' => $doctor->id,
            'type' => 'consultation',
            'scheduled_at' => now()->addDay()->toDateTimeString(),
        ])->assertForbidden();
    }
}
