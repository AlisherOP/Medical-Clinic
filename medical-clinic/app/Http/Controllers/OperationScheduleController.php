<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Room;
use App\Services\AppointmentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationScheduleController extends Controller
{
    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    /**
     * Display the operation schedule dashboard with the 4 real-time top metric bars.
     */
    public function index(Request $request): View|JsonResponse
    {
        $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $selectedDate = $request->input('date', now()->toDateString());
        $canManageOperations = $request->user()?->canManageOperations() ?? false;

        // Base query for surgical cases scheduled on the selected date
        $baseQuery = Appointment::where(function ($q) {
            $q->where('type', 'operation')
                ->orWhere('type', 'emergency');
        })->whereDate('scheduled_at', $selectedDate);

        // 1. Today's Caseload (Emergency Priority)
        $totalCaseload = (clone $baseQuery)->count();
        $emergencyCases = (clone $baseQuery)->where(function ($q) {
            $q->where('type', 'emergency')
                ->orWhere('notes', 'like', '%emergency%')
                ->orWhere('diagnosis', 'like', '%emergency%');
        })->count();
        $electiveCases = max(0, $totalCaseload - $emergencyCases);

        // 2. Today's Completed (Pending Active)
        $completedCases = (clone $baseQuery)->where('status', 'completed')->count();
        $activeCases = (clone $baseQuery)->where('status', 'in_progress')->count();
        $pendingCases = (clone $baseQuery)->whereIn('status', ['scheduled', 'waiting'])->count();

        // 3. Today's Cancelled (Audit logs stored safely)
        $cancelledCases = (clone $baseQuery)->where('status', 'cancelled')->count();

        // 4. Theatre Utilization & Average Duration
        $activeTheatresCount = Room::where('type', 'operation_theater')->where('is_active', true)->count();
        if ($activeTheatresCount === 0) {
            $activeTheatresCount = 2; // Default 2 Operating Theatres if not yet seeded
        }

        $totalSurgeriesDuration = (clone $baseQuery)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->sum('duration_minutes');

        $avgDuration = (int) round((clone $baseQuery)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->avg('duration_minutes') ?? 0);

        // Daily standard operating theatre availability: 8 hours (480 mins) per room
        $availableCapacityMinutes = $activeTheatresCount * 480;
        $utilizationRate = $availableCapacityMinutes > 0
            ? min(100.0, round(($totalSurgeriesDuration / $availableCapacityMinutes) * 100, 1))
            : 0.0;

        $metrics = [
            'caseload' => [
                'total' => $totalCaseload,
                'emergency' => $emergencyCases,
                'elective' => $electiveCases,
            ],
            'completed' => [
                'completed' => $completedCases,
                'active' => $activeCases,
                'pending' => $pendingCases,
            ],
            'cancelled' => [
                'cancelled' => $cancelledCases,
                'audit_status' => 'Audit logs stored safely',
            ],
            'theatre_utilization' => [
                'rate' => $utilizationRate,
                'avg_duration_minutes' => $avgDuration,
                'total_booked_minutes' => (int) $totalSurgeriesDuration,
                'active_theatres' => $activeTheatresCount,
            ],
        ];

        $operations = (clone $baseQuery)
            ->with(['patient.user', 'doctor.user', 'doctor.department'])
            ->orderBy('scheduled_at')
            ->orderBy('queue_number')
            ->get();

        // Return real-time JSON feed if requested
        if ($request->wantsJson() || $request->query('feed') === '1') {
            $operationRows = $operations->map(function (Appointment $op) {
                return [
                    'id' => $op->id,
                    'queue_number' => sprintf('%02d', $op->queue_number),
                    'patient_name' => $op->patient?->user?->full_name ?? 'Unknown Patient',
                    'doctor_name' => 'Dr. '.($op->doctor?->user?->last_name ?? 'Surgeon'),
                    'department' => $op->doctor?->department?->name ?? 'Surgery',
                    'theatre' => $op->doctor?->consultation_room ?? 'OR Suite 1',
                    'scheduled_time' => Carbon::parse($op->scheduled_at)->format('H:i'),
                    'duration_minutes' => $op->duration_minutes ?? 60,
                    'type' => $op->type,
                    'status' => $op->status,
                    'notes' => $op->notes,
                ];
            });

            return response()->json([
                'success' => true,
                'date' => $selectedDate,
                'can_manage' => $canManageOperations,
                'metrics' => $metrics,
                'operations' => $operationRows,
            ]);
        }

        $doctors = $canManageOperations ? Doctor::with(['user', 'department'])->get() : collect();
        $patients = $canManageOperations ? Patient::with('user')->get() : collect();

        return view('operations.index', compact(
            'metrics',
            'selectedDate',
            'operations',
            'canManageOperations',
            'doctors',
            'patients'
        ));
    }

    /**
     * Schedule a new operation or emergency surgical case (Doctors & Admins only).
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeOperationManagement($request);

        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:480'],
            'type' => ['required', Rule::in(['operation', 'emergency'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment = $this->appointmentService->book([
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $validated['doctor_id'],
            'scheduled_at' => $validated['scheduled_at'],
            'duration_minutes' => $validated['duration_minutes'] ?? 60,
            'type' => $validated['type'],
            'notes' => $validated['notes'] ?? null,
        ], $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Operation scheduled successfully.',
            'operation' => $appointment->load(['patient.user', 'doctor.user']),
        ], 201);
    }

    /**
     * Start an operation in the theatre (Doctors & Admins only).
     */
    public function start(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeOperationManagement($request);

        $updated = $this->appointmentService->startConsultation($appointment);

        return response()->json([
            'success' => true,
            'message' => 'Operation started in theatre.',
            'status' => $updated->status,
        ]);
    }

    /**
     * Mark an operation as completed (Doctors & Admins only).
     */
    public function complete(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeOperationManagement($request);

        $validated = $request->validate([
            'diagnosis' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->appointmentService->complete(
            $appointment,
            $validated['diagnosis'] ?? null,
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Operation completed.',
            'status' => $updated->status,
        ]);
    }

    /**
     * Cancel an operation case (Doctors & Admins only).
     */
    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeOperationManagement($request);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->appointmentService->cancel($appointment, $validated['reason'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Operation cancelled and logged.',
            'status' => $updated->status,
        ]);
    }

    /**
     * Ensure only doctors and admins can modify operation schedules.
     */
    private function authorizeOperationManagement(?Request $request = null): void
    {
        $user = $request?->user() ?? auth()->user();

        abort_unless($user?->canManageOperations(), 403);
    }
}
