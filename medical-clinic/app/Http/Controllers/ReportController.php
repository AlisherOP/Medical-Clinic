<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $fromInput = $request->input('from');
        $toInput = $request->input('to');

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : now()->subDays(30)->startOfDay();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : now()->endOfDay();

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $apptDateCol = $this->resolveAppointmentDateColumn();

        // Appointments in window
        $appointmentsQuery = Appointment::query();
        if ($apptDateCol) {
            $appointmentsQuery->whereBetween($apptDateCol, [$fromDate, $toDate]);
        }

        $totalAppointments = (clone $appointmentsQuery)->count();
        $completedCount = 0;
        $cancelledCount = 0;
        $pendingCount = 0;
        $noShowCount = 0;

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'status')) {
            $statusCounts = (clone $appointmentsQuery)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->mapWithKeys(fn ($count, $status) => [strtolower((string) $status) => (int) $count]);

            $completedCount = ($statusCounts['completed'] ?? 0) + ($statusCounts['done'] ?? 0);
            $cancelledCount = ($statusCounts['cancelled'] ?? 0) + ($statusCounts['canceled'] ?? 0);
            $noShowCount = ($statusCounts['no_show'] ?? 0) + ($statusCounts['no-show'] ?? 0) + ($statusCounts['noshow'] ?? 0);
            $pendingCount = ($statusCounts['pending'] ?? 0)
                + ($statusCounts['scheduled'] ?? 0)
                + ($statusCounts['waiting'] ?? 0)
                + ($statusCounts['checked_in'] ?? 0)
                + ($statusCounts['in_progress'] ?? 0);
        }

        $completionRate = $totalAppointments > 0
            ? round(($completedCount / $totalAppointments) * 100, 1)
            : 0;

        // New patients registered in window
        $patientsQuery = Patient::query();
        if (Schema::hasColumn('patients', 'created_at')) {
            $patientsQuery->whereBetween('created_at', [$fromDate, $toDate]);
        }
        $newPatientsCount = $patientsQuery->count();

        // Bed occupancy snapshot
        $totalBeds = Schema::hasTable('beds') ? Bed::count() : 0;
        $occupiedBeds = Schema::hasTable('bed_assignments')
            ? BedAssignment::whereNull('discharged_at')->count()
            : 0;
        $occupancyRate = $totalBeds > 0
            ? round(($occupiedBeds / $totalBeds) * 100, 1)
            : 0;

        // Doctor workload breakdown
        $doctorWorkload = collect();
        if (Schema::hasTable('doctors') && Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'doctor_id')) {
            $doctors = Doctor::with('user')->get();
            $doctorWorkload = $doctors->map(function ($doctor) use ($fromDate, $toDate, $apptDateCol) {
                $q = Appointment::where('doctor_id', $doctor->id);
                if ($apptDateCol) {
                    $q->whereBetween($apptDateCol, [$fromDate, $toDate]);
                }

                $total = (clone $q)->count();
                $completed = Schema::hasColumn('appointments', 'status')
                    ? (clone $q)->whereIn('status', ['completed', 'done'])->count()
                    : 0;
                $cancelled = Schema::hasColumn('appointments', 'status')
                    ? (clone $q)->whereIn('status', ['cancelled', 'canceled'])->count()
                    : 0;

                $name = $doctor->user?->full_name
                    ?? trim(($doctor->user?->first_name ?? '') . ' ' . ($doctor->user?->last_name ?? ''))
                    ?: ('Doctor #' . $doctor->id);

                return [
                    'id' => $doctor->id,
                    'name' => 'Dr. ' . $name,
                    'specialty' => $doctor->specialization ?? $doctor->specialty ?? 'General Practice',
                    'total' => $total,
                    'completed' => $completed,
                    'cancelled' => $cancelled,
                    'rate' => $total > 0 ? round(($completed / $total) * 100) : 0,
                ];
            })->sortByDesc('total')->values();
        }

        // Recent appointment records for the report table (up to 15)
        $reportAppointments = collect();
        if (Schema::hasTable('appointments')) {
            $listQuery = Appointment::with(['patient.user', 'doctor.user']);
            if ($apptDateCol) {
                $listQuery->whereBetween($apptDateCol, [$fromDate, $toDate])
                    ->orderByDesc($apptDateCol);
            } else {
                $listQuery->orderByDesc('id');
            }
            $reportAppointments = $listQuery->take(15)->get();
        }

        $filters = [
            'from' => $fromDate->toDateString(),
            'to' => $toDate->toDateString(),
        ];

        return view('reports.index', compact(
            'filters',
            'totalAppointments',
            'completedCount',
            'pendingCount',
            'cancelledCount',
            'noShowCount',
            'completionRate',
            'newPatientsCount',
            'totalBeds',
            'occupiedBeds',
            'occupancyRate',
            'doctorWorkload',
            'reportAppointments'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $fromInput = $request->input('from');
        $toInput = $request->input('to');

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : now()->subDays(30)->startOfDay();
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : now()->endOfDay();

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $apptDateCol = $this->resolveAppointmentDateColumn();

        $query = Appointment::with(['patient.user', 'doctor.user']);
        if ($apptDateCol) {
            $query->whereBetween($apptDateCol, [$fromDate, $toDate])->orderByDesc($apptDateCol);
        } else {
            $query->orderByDesc('id');
        }

        $appointments = $query->get();
        $filename = 'qms-clinical-report-' . $fromDate->toDateString() . '-to-' . $toDate->toDateString() . '.csv';

        return response()->streamDownload(function () use ($appointments, $fromDate, $toDate, $apptDateCol) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['QMS Clinical Operations Summary Report']);
            fputcsv($handle, ['Reporting Window', $fromDate->toDateString() . ' to ' . $toDate->toDateString()]);
            fputcsv($handle, ['Generated At', now()->toDateTimeString()]);
            fputcsv($handle, []);
            fputcsv($handle, ['Appointment ID', 'Date & Time', 'Patient', 'Doctor', 'Status']);

            foreach ($appointments as $appt) {
                $rawDate = $apptDateCol ? ($appt->{$apptDateCol} ?? null) : $appt->created_at;
                $dateStr = $rawDate ? Carbon::parse($rawDate)->format('Y-m-d H:i') : 'Unscheduled';

                $patientName = $appt->patient?->user?->full_name
                    ?? ($appt->patient?->user ? trim(($appt->patient->user->first_name ?? '') . ' ' . ($appt->patient->user->last_name ?? '')) : null)
                    ?: ($appt->patient_id ? 'Patient #' . $appt->patient_id : 'Walk-in');

                $doctorName = $appt->doctor?->user?->full_name
                    ? ('Dr. ' . $appt->doctor->user->full_name)
                    : ($appt->doctor?->user ? 'Dr. ' . trim(($appt->doctor->user->first_name ?? '') . ' ' . ($appt->doctor->user->last_name ?? '')) : 'Unassigned');

                fputcsv($handle, [
                    $appt->id,
                    $dateStr,
                    $patientName,
                    $doctorName,
                    ucfirst(str_replace('_', ' ', (string) ($appt->status ?? 'scheduled'))),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function resolveAppointmentDateColumn(): ?string
    {
        if (! Schema::hasTable('appointments')) {
            return null;
        }

        foreach (['scheduled_at', 'appointment_date', 'date', 'created_at'] as $col) {
            if (Schema::hasColumn('appointments', $col)) {
                return $col;
            }
        }

        return null;
    }
}
