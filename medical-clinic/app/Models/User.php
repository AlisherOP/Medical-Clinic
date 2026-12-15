<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    // 'role' is deliberately NOT fillable: it must be set explicitly
    // (public registration = 'patient', staff roles only via an admin page).
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'date_of_birth',
        'gender',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'date_of_birth' => 'date',
        ];
    }

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function recordedVitals(): HasMany
    {
        return $this->hasMany(PatientVital::class, 'recorded_by');
    }

    public function dispensedPrescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class, 'dispensed_by');
    }

    public function performedLabOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'performed_by');
    }

    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    public function createdAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'created_by');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Determine whether the user may open the clinic-wide Doctors Directory.
     */
    public function canViewDoctorsDirectory(): bool
    {
        // Access is decided by role only: names are user-chosen at registration and must never grant access.
        return $this->hasRole('admin');
    }

    /**
     * Determine whether the user may open the Doctors section of the app.
     */
    public function canAccessDoctorsSection(): bool
    {
        return $this->canViewDoctorsDirectory() || $this->hasRole('doctor');
    }

    /**
     * Determine whether the user may manage appointments on the full queue board.
     */
    public function canManageAppointments(): bool
    {
        return $this->hasRole('admin', 'receptionist');
    }

    /**
     * Determine whether the user may modify surgical schedules and operation cases.
     */
    public function canManageOperations(): bool
    {
        return $this->hasRole('admin', 'doctor');
    }

    /**
     * Determine whether the user may open the Dashboard section of the app.
     */
    public function canAccessDashboardSection(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Determine whether the user may open the Users & Entries section of the app.
     */
    public function canAccessUsersSection(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Determine whether the user may open the Analytics section of the app.
     */
    public function canAccessAnalyticsSection(): bool
    {
        return $this->hasRole('admin', 'doctor');
    }

    /**
     * Determine whether the user may open the Audit Logs section of the app.
     */
    public function canAccessAuditLogsSection(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Route name of the page this user lands on after signing in.
     *
     * Roles without queue management only get the full-screen lobby on appointments.index,
     * which has no sidebar, so they are sent to a page with navigation instead.
     */
    public function homeRouteName(): string
    {
        return match (true) {
            $this->canAccessDashboardSection() => 'dashboard',
            $this->canManageAppointments() => 'appointments.index',
            $this->hasRole('doctor') => 'doctors.index',
            default => 'operations.index',
        };
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
