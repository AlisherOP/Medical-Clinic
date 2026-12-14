<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DoctorController extends Controller
{
    /**
     * Show the signed-in doctor's workspace, or the clinic-wide doctor directory to admins.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $doctor = $user && $user->hasRole('doctor')
            ? $user->doctor()->with(['user', 'department'])->first()
            : null;

        if ($doctor) {
            return $this->doctorWorkspace($request, $doctor);
        }

        abort_if(
            $user?->hasRole('doctor'),
            403,
            'Your doctor profile has not been set up yet. Ask an administrator to link it to a department.'
        );

        abort_unless($user?->canViewDoctorsDirectory(), 403);

        return $this->clinicDirectory();
    }

    /**
     * Show a specific doctor's workspace statistics to admins or the doctor themselves.
     */
    public function show(Request $request, Doctor $doctor): View
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->canViewDoctorsDirectory() || $doctor->user_id === $user->id),
            403
        );

        $doctor->loadMissing(['user', 'department']);

        return $this->doctorWorkspace(
            $request,
            $doctor,
            isOwnWorkspace: $doctor->user_id === $user->id
        );
    }

    /**
     * Show the consultation record for a completed appointment.
     */
    public function appointmentSummary(Request $request, Doctor $doctor, Appointment $appointment): View
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->canViewDoctorsDirectory() || $doctor->user_id === $user->id),
            403
        );

        abort_unless($appointment->doctor_id === $doctor->id && $appointment->status === 'completed', 404);

        $appointment->load([
            'patient.user',
            'doctor.user',
            'doctor.department',
            'prescription.items.medicine',
        ]);

        $patientHistory = $appointment->patient
            ? $appointment->patient->appointments()
                ->with(['doctor.user', 'doctor.department', 'prescription'])
                ->orderByDesc('scheduled_at')
                ->get()
            : collect();

        return view('doctors.appointment-summary', [
            'doctor' => $doctor,
            'appointment' => $appointment,
            'patientHistory' => $patientHistory,
            'isOwnWorkspace' => $doctor->user_id === $user->id,
        ]);
    }

    /**
     * Doctor workspace with their own appointments and patient panel.
     */
    private function doctorWorkspace(Request $request, Doctor $doctor, bool $isOwnWorkspace = true): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $fromInput = $request->input('from');
        $toInput = $request->input('to');
        $statusInput = strtolower(trim((string) $request->input('status', 'all')));
        $searchInput = trim((string) $request->input('search', ''));

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : null;
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : null;

        $appointmentsQuery = $doctor->appointments()
            ->with(['patient.user', 'prescription'])
            ->where('status', '!=', 'completed')
            ->orderByDesc('scheduled_at');

        if ($fromDate) {
            $appointmentsQuery->where('scheduled_at', '>=', $fromDate);
        }

        if ($toDate) {
            $appointmentsQuery->where('scheduled_at', '<=', $toDate);
        }

        if ($statusInput !== '' && $statusInput !== 'all') {
            $appointmentsQuery->where('status', $statusInput);
        }

        if ($searchInput !== '') {
            $this->applyAppointmentPatientSearch($appointmentsQuery, $searchInput);
        }

        $appointments = $appointmentsQuery->get();

        $statusCounts = $doctor->appointments()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalAppointments = $doctor->appointments()->count();
        $todayAppointments = $doctor->appointments()
            ->whereDate('scheduled_at', now()->toDateString())
            ->count();
        $upcomingAppointments = $doctor->appointments()
            ->where('scheduled_at', '>=', now())
            ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
            ->count();
        $completedAppointments = (int) ($statusCounts['completed'] ?? 0);
        $cancelledAppointments = (int) ($statusCounts['cancelled'] ?? 0);
        $pendingAppointments = (int) ($statusCounts['scheduled'] ?? 0)
            + (int) ($statusCounts['waiting'] ?? 0);
        $inProgressAppointments = (int) ($statusCounts['in_progress'] ?? 0);

        $patientsQuery = Patient::query()
            ->with('user')
            ->whereHas('appointments', fn ($query) => $query->where('doctor_id', $doctor->id));

        if ($searchInput !== '') {
            $this->applyPatientSearch($patientsQuery, $searchInput);
        }

        $patients = $patientsQuery->orderBy('mrn')->get();

        $completedVisits = $doctor->appointments()
            ->with(['patient.user', 'prescription'])
            ->where('status', 'completed')
            ->orderByDesc('scheduled_at')
            ->get();

        $patientVisits = $doctor->appointments()
            ->select(
                'patient_id',
                DB::raw('COUNT(*) as visits'),
                DB::raw('MAX(scheduled_at) as last_visit')
            )
            ->groupBy('patient_id')
            ->get()
            ->keyBy('patient_id');

        return view('doctors.dashboard', [
            'doctor' => $doctor,
            'isOwnWorkspace' => $isOwnWorkspace,
            'workspaceUrl' => $isOwnWorkspace
                ? route('doctors.index')
                : route('doctors.show', $doctor),
            'appointments' => $appointments,
            'patients' => $patients,
            'patientVisits' => $patientVisits,
            'completedVisits' => $completedVisits,
            'totalAppointments' => $totalAppointments,
            'totalPatients' => $patientVisits->count(),
            'todayAppointments' => $todayAppointments,
            'upcomingAppointments' => $upcomingAppointments,
            'completedAppointments' => $completedAppointments,
            'cancelledAppointments' => $cancelledAppointments,
            'pendingAppointments' => $pendingAppointments,
            'inProgressAppointments' => $inProgressAppointments,
            'filters' => [
                'from' => $fromInput ?: '',
                'to' => $toInput ?: '',
                'status' => $statusInput ?: 'all',
                'search' => $searchInput,
            ],
        ]);
    }

    /**
     * Clinic-wide doctor directory for non-doctor staff accounts.
     */
    private function clinicDirectory(): View
    {
        $doctors = Doctor::query()
            ->with(['user', 'department'])
            ->withCount('appointments')
            ->orderBy('id')
            ->get();

        $patientCounts = Appointment::query()
            ->select('doctor_id', DB::raw('COUNT(DISTINCT patient_id) as total'))
            ->groupBy('doctor_id')
            ->pluck('total', 'doctor_id');

        $completedCounts = Appointment::query()
            ->select('doctor_id', DB::raw('COUNT(*) as total'))
            ->where('status', 'completed')
            ->groupBy('doctor_id')
            ->pluck('total', 'doctor_id');

        return view('doctors.index', [
            'doctors' => $doctors,
            'patientCounts' => $patientCounts,
            'completedCounts' => $completedCounts,
            'totalDoctors' => $doctors->count(),
            'totalDepartments' => Department::count(),
            'totalPatients' => Patient::count(),
            'todayAppointments' => Appointment::whereDate('scheduled_at', now()->toDateString())->count(),
        ]);
    }

    /**
     * Restrict an appointment query to patients matching a name, MRN or email search term.
     */
    private function applyAppointmentPatientSearch($query, string $search): void
    {
        $like = '%'.$search.'%';

        $query->whereHas('patient', function ($patientQuery) use ($like) {
            $patientQuery->where('mrn', 'like', $like)
                ->orWhereHas('user', function ($userQuery) use ($like) {
                    $userQuery->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
        });
    }

    /**
     * Restrict a patient query to matching name, MRN or email search terms.
     */
    private function applyPatientSearch($query, string $search): void
    {
        $like = '%'.$search.'%';

        $query->where(function ($patientQuery) use ($like) {
            $patientQuery->where('mrn', 'like', $like)
                ->orWhereHas('user', function ($userQuery) use ($like) {
                    $userQuery->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
        });
    }
}
