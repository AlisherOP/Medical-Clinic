<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    /**
     * Book a new appointment safely with overlap prevention and race-safe queue numbering.
     *
     * @param  array{
     *     patient_id: int,
     *     doctor_id: int,
     *     type: string,
     *     scheduled_at: string|\DateTimeInterface,
     *     duration_minutes?: int,
     *     diagnosis?: ?string,
     *     notes?: ?string
     * }  $data
     *
     * @throws ValidationException
     */
    public function book(array $data, ?User $createdBy = null): Appointment
    {
        return DB::transaction(function () use ($data, $createdBy) {
            // Lock the doctor's record to serialize concurrent bookings for this doctor
            $doctor = Doctor::where('id', $data['doctor_id'])->lockForUpdate()->firstOrFail();

            $start = Carbon::parse($data['scheduled_at']);
            $duration = (int) ($data['duration_minutes'] ?? 15);

            if ($duration <= 0) {
                throw ValidationException::withMessages([
                    'duration_minutes' => 'Appointment duration must be at least 1 minute.',
                ]);
            }

            $end = (clone $start)->addMinutes($duration);

            // Check for overlapping active appointments for this doctor
            $overlap = Appointment::where('doctor_id', $doctor->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where(function ($query) use ($start, $end) {
                    $query->whereRaw(
                        'scheduled_at < ? AND DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?',
                        [$end->toDateTimeString(), $start->toDateTimeString()]
                    );
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The selected doctor already has an active appointment during this time window.',
                ]);
            }

            $queueNumber = $this->nextQueueNumber($doctor->id, $start->toDateString());

            $appointment = new Appointment([
                'patient_id' => $data['patient_id'],
                'doctor_id' => $doctor->id,
                'type' => $data['type'] ?? 'consultation',
                'scheduled_at' => $start,
                'duration_minutes' => $duration,
                'status' => 'scheduled',
                'diagnosis' => $data['diagnosis'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $appointment->queue_number = $queueNumber;
            if ($createdBy) {
                $appointment->creator()->associate($createdBy);
            }

            $appointment->save();

            return $appointment;
        });
    }

    /**
     * Reschedule an appointment and/or reassign doctor safely with overlap prevention.
     *
     * @param  array{
     *     doctor_id: int,
     *     scheduled_at: string|\DateTimeInterface,
     *     duration_minutes?: int,
     *     notes?: ?string
     * }  $data
     *
     * @throws ValidationException
     */
    public function reschedule(Appointment $appointment, array $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data) {
            $targetDoctorId = (int) $data['doctor_id'];
            $doctor = Doctor::where('id', $targetDoctorId)->lockForUpdate()->firstOrFail();

            // Re-read the status under lock so a concurrent complete/cancel is respected
            $appointment->refresh();

            if (in_array($appointment->status, ['in_progress', 'completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot reschedule an appointment in '{$appointment->status}' status.",
                ]);
            }

            $start = Carbon::parse($data['scheduled_at']);
            $duration = (int) ($data['duration_minutes'] ?? $appointment->duration_minutes ?? 15);

            if ($duration <= 0) {
                throw ValidationException::withMessages([
                    'duration_minutes' => 'Appointment duration must be at least 1 minute.',
                ]);
            }

            $end = (clone $start)->addMinutes($duration);

            // Check for overlapping active appointments for target doctor, excluding this appointment
            $overlap = Appointment::where('doctor_id', $doctor->id)
                ->where('id', '!=', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where(function ($query) use ($start, $end) {
                    $query->whereRaw(
                        'scheduled_at < ? AND DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?',
                        [$end->toDateTimeString(), $start->toDateTimeString()]
                    );
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The selected doctor already has an active appointment during this time window.',
                ]);
            }

            // Recalculate queue number if doctor or date changed
            $currentDate = Carbon::parse($appointment->scheduled_at)->toDateString();
            $newDate = $start->toDateString();
            $queueNumber = $appointment->queue_number;

            if ($appointment->doctor_id !== $doctor->id || $currentDate !== $newDate) {
                $queueNumber = $this->nextQueueNumber($doctor->id, $newDate, $appointment->id);
            }

            $notes = $appointment->notes;
            if (! empty($data['notes'])) {
                $notes = $notes ? "{$notes}\nRescheduled: {$data['notes']}" : "Rescheduled: {$data['notes']}";
            }

            $appointment->fill([
                'doctor_id' => $doctor->id,
                'scheduled_at' => $start,
                'duration_minutes' => $duration,
                'status' => 'scheduled',
                'notes' => $notes,
            ]);

            // queue_number is not mass-assignable, so it must be set explicitly
            $appointment->queue_number = $queueNumber;
            $appointment->save();

            return $appointment;
        });
    }

    /**
     * Mark patient as arrived and waiting in queue.
     */
    public function checkIn(Appointment $appointment): Appointment
    {
        if ($appointment->status !== 'scheduled') {
            throw ValidationException::withMessages([
                'status' => "Cannot check in appointment currently in '{$appointment->status}' status.",
            ]);
        }

        $appointment->update(['status' => 'waiting']);

        return $appointment;
    }

    /**
     * Begin consultation with doctor.
     */
    public function startConsultation(Appointment $appointment): Appointment
    {
        if (! in_array($appointment->status, ['scheduled', 'waiting'], true)) {
            throw ValidationException::withMessages([
                'status' => "Cannot start consultation for an appointment in '{$appointment->status}' status.",
            ]);
        }

        return DB::transaction(function () use ($appointment) {
            // Serialize with other status changes for this doctor
            Doctor::where('id', $appointment->doctor_id)->lockForUpdate()->first();

            $doctorBusy = Appointment::where('doctor_id', $appointment->doctor_id)
                ->where('id', '!=', $appointment->id)
                ->where('status', 'in_progress')
                ->exists();

            if ($doctorBusy) {
                throw ValidationException::withMessages([
                    'status' => 'This doctor is already in a consultation. Complete it before calling in the next patient.',
                ]);
            }

            $appointment->update(['status' => 'in_progress']);

            return $appointment;
        });
    }

    /**
     * Complete consultation with diagnosis, notes and an optional prescribed medicine.
     */
    public function complete(
        Appointment $appointment,
        ?string $diagnosis = null,
        ?string $notes = null,
        ?string $prescribedMedicine = null
    ): Appointment {
        if ($appointment->status === 'cancelled') {
            throw ValidationException::withMessages([
                'status' => 'Cannot complete an appointment that has already been cancelled.',
            ]);
        }

        if (! $appointment->isCurrentlyOnLobbyDisplay()) {
            throw ValidationException::withMessages([
                'status' => "Only appointments currently showing on the Lobby TV Display (today's scheduled, waiting or in-consultation visits) can be completed.",
            ]);
        }

        return DB::transaction(function () use ($appointment, $diagnosis, $notes, $prescribedMedicine) {
            $updates = ['status' => 'completed'];

            if ($diagnosis !== null) {
                $updates['diagnosis'] = $diagnosis;
            }

            // Append consultation notes so the chief complaint and history are kept
            if ($notes !== null && trim($notes) !== '') {
                $updates['notes'] = $appointment->notes
                    ? "{$appointment->notes}\nConsultation notes: {$notes}"
                    : $notes;
            }

            $appointment->update($updates);

            if ($prescribedMedicine !== null && trim($prescribedMedicine) !== '') {
                $appointment->prescription()->updateOrCreate([], [
                    'notes' => trim($prescribedMedicine),
                ]);
            }

            return $appointment;
        });
    }

    /**
     * Cancel appointment, freeing the slot in active_slot.
     */
    public function cancel(Appointment $appointment, ?string $reason = null): Appointment
    {
        if ($appointment->status === 'completed') {
            throw ValidationException::withMessages([
                'status' => 'Cannot cancel an appointment that has already been completed.',
            ]);
        }

        $notes = $appointment->notes;
        if ($reason) {
            $notes = $notes ? "{$notes}\nCancellation reason: {$reason}" : "Cancellation reason: {$reason}";
        }

        $appointment->update([
            'status' => 'cancelled',
            'notes' => $notes,
        ]);

        return $appointment;
    }

    /**
     * Next free queue number for a doctor on a given day.
     *
     * Soft-deleted rows are included because the unique_doctor_daily_queue index still counts them.
     */
    private function nextQueueNumber(int $doctorId, string $date, ?int $exceptAppointmentId = null): int
    {
        $max = Appointment::withTrashed()
            ->where('doctor_id', $doctorId)
            ->whereDate('scheduled_at', $date)
            ->when($exceptAppointmentId, fn ($query) => $query->where('id', '!=', $exceptAppointmentId))
            ->max('queue_number');

        return (int) ($max ?? 0) + 1;
    }

    /**
     * Mark patient as no-show, freeing the slot.
     */
    public function markNoShow(Appointment $appointment): Appointment
    {
        if ($appointment->status === 'completed') {
            throw ValidationException::withMessages([
                'status' => 'Cannot mark a completed appointment as no-show.',
            ]);
        }

        $appointment->update(['status' => 'no_show']);

        return $appointment;
    }
}
