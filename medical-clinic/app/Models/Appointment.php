<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    // Not fillable on purpose:
    //  - appointment_date, active_slot: generated (STORED) columns, MySQL rejects writes to them
    //  - queue_number, created_by: assigned by the server, never taken from request input
    protected $fillable = [
        'patient_id',
        'doctor_id',
        'type',
        'scheduled_at',
        'duration_minutes',
        'status',
        'diagnosis',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'appointment_date' => 'date',
            'active_slot' => 'datetime',
        ];
    }

    /**
     * Determine whether this appointment is currently visible on the Lobby TV Display.
     *
     * The display only renders today's scheduled, waiting and in-progress visits.
     */
    public function isCurrentlyOnLobbyDisplay(): bool
    {
        return $this->scheduled_at?->isToday() === true
            && in_array($this->status, ['scheduled', 'waiting', 'in_progress'], true);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bedAssignments(): HasMany
    {
        return $this->hasMany(BedAssignment::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(PatientVital::class);
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
