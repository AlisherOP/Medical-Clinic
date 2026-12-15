<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedAssignment;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            $request->user()?->canAccessAnalyticsSection(),
            403,
            'Only administrators and doctors can access Analytics.'
        );

        $days = (int) $request->input('days', 14);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 14;
        }

        $startDate = now()->subDays($days - 1)->startOfDay();
        $endDate = now()->endOfDay();

        $apptDateCol = $this->resolveAppointmentDateColumn();

        $appointmentsInWindow = collect();
        if (Schema::hasTable('appointments')) {
            $query = Appointment::with(['doctor.user']);
            if ($apptDateCol) {
                $query->whereBetween($apptDateCol, [$startDate, $endDate]);
            }
            $appointmentsInWindow = $query->get();
        }

        $totalVisits = $appointmentsInWindow->count();

        // Status breakdown
        $completedCount = 0;
        $pendingCount = 0;
        $cancelledCount = 0;
        $noShowCount = 0;

        foreach ($appointmentsInWindow as $appt) {
            $status = strtolower(trim((string) ($appt->status ?? 'scheduled')));
            if (in_array($status, ['completed', 'done'], true)) {
                $completedCount++;
            } elseif (in_array($status, ['cancelled', 'canceled'], true)) {
                $cancelledCount++;
            } elseif (in_array($status, ['no_show', 'no-show', 'noshow'], true)) {
                $noShowCount++;
            } else {
                $pendingCount++;
            }
        }

        $completionRate = $totalVisits > 0 ? round(($completedCount / $totalVisits) * 100, 1) : 0;
        $cancellationRate = $totalVisits > 0 ? round(($cancelledCount / $totalVisits) * 100, 1) : 0;

        $statusBreakdown = [
            [
                'label' => 'Completed',
                'count' => $completedCount,
                'pct' => $totalVisits > 0 ? round(($completedCount / $totalVisits) * 100) : 0,
                'bar_class' => 'bg-[#14241E]',
            ],
            [
                'label' => 'Pending / Active',
                'count' => $pendingCount,
                'pct' => $totalVisits > 0 ? round(($pendingCount / $totalVisits) * 100) : 0,
                'bar_class' => 'bg-[#B45309]',
            ],
            [
                'label' => 'Cancelled',
                'count' => $cancelledCount,
                'pct' => $totalVisits > 0 ? round(($cancelledCount / $totalVisits) * 100) : 0,
                'bar_class' => 'bg-[#B91C1C]',
            ],
            [
                'label' => 'No-Show',
                'count' => $noShowCount,
                'pct' => $totalVisits > 0 ? round(($noShowCount / $totalVisits) * 100) : 0,
                'bar_class' => 'bg-[#6E716A]',
            ],
        ];

        // Daily trend series
        $groupedByDay = [];
        foreach ($appointmentsInWindow as $appt) {
            $rawDate = $apptDateCol ? ($appt->{$apptDateCol} ?? null) : $appt->created_at;
            if (! $rawDate) {
                continue;
            }
            $dayKey = Carbon::parse($rawDate)->toDateString();
            $groupedByDay[$dayKey] = ($groupedByDay[$dayKey] ?? 0) + 1;
        }

        $dailySeries = [];
        $maxDailyCount = 1;
        $peakDayLabel = 'N/A';
        $peakDayCount = 0;

        for ($i = 0; $i < $days; $i++) {
            $dayCarbon = $startDate->copy()->addDays($i);
            $key = $dayCarbon->toDateString();
            $count = (int) ($groupedByDay[$key] ?? 0);

            if ($count > $maxDailyCount) {
                $maxDailyCount = $count;
            }
            if ($count > $peakDayCount) {
                $peakDayCount = $count;
                $peakDayLabel = $dayCarbon->format('M d');
            }

            $dailySeries[] = [
                'date' => $key,
                'label' => $days <= 14 ? $dayCarbon->format('M d') : ($i % 3 === 0 ? $dayCarbon->format('M d') : ''),
                'full_label' => $dayCarbon->format('M d, Y'),
                'count' => $count,
            ];
        }

        $avgDailyVisits = round($totalVisits / max(1, $days), 1);

        // Top doctors by visit count in window
        $topDoctors = collect();
        if (Schema::hasTable('doctors') && Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'doctor_id')) {
            $topDoctors = Doctor::with('user')
                ->get()
                ->map(function ($doctor) use ($appointmentsInWindow) {
                    $docAppts = $appointmentsInWindow->where('doctor_id', $doctor->id);
                    $total = $docAppts->count();
                    $completed = $docAppts->filter(fn ($a) => in_array(strtolower((string) ($a->status ?? '')), ['completed', 'done'], true))->count();
                    $name = $doctor->user?->full_name
                        ?? trim(($doctor->user?->first_name ?? '').' '.($doctor->user?->last_name ?? ''))
                        ?: ('Doctor #'.$doctor->id);

                    return [
                        'name' => 'Dr. '.$name,
                        'specialty' => $doctor->specialization ?? $doctor->specialty ?? 'General Practice',
                        'total' => $total,
                        'completed' => $completed,
                    ];
                })
                ->sortByDesc('total')
                ->take(5)
                ->values();
        }

        $maxDoctorVisits = max(1, (int) ($topDoctors->max('total') ?? 1));

        // Clinic totals
        $totalPatients = Schema::hasTable('patients') ? Patient::count() : 0;
        $totalBeds = Schema::hasTable('beds') ? Bed::count() : 0;
        $occupiedBeds = Schema::hasTable('bed_assignments') ? BedAssignment::whereNull('discharged_at')->count() : 0;

        $occupancyRate = $totalBeds > 0
            ? round(($occupiedBeds / $totalBeds) * 100, 1)
            : 0;

        // New patients registered in the selected window
        $newPatientsCount = 0;
        if (Schema::hasTable('patients')) {
            $patientsQuery = Patient::query();
            if (Schema::hasColumn('patients', 'created_at')) {
                $patientsQuery->whereBetween('created_at', [$startDate, $endDate]);
            }
            $newPatientsCount = $patientsQuery->count();
        }

        // Recent appointment records for the report log (up to 15)
        $reportAppointments = collect();
        if (Schema::hasTable('appointments')) {
            $listQuery = Appointment::with(['patient.user', 'doctor.user']);
            if ($apptDateCol) {
                $listQuery->whereBetween($apptDateCol, [$startDate, $endDate])
                    ->orderByDesc($apptDateCol);
            } else {
                $listQuery->orderByDesc('id');
            }
            $reportAppointments = $listQuery->take(15)->get();
        }

        $exportFrom = $startDate->toDateString();
        $exportTo = $endDate->toDateString();

        return view('analytics.index', compact(
            'days',
            'totalVisits',
            'completedCount',
            'pendingCount',
            'cancelledCount',
            'noShowCount',
            'completionRate',
            'cancellationRate',
            'statusBreakdown',
            'dailySeries',
            'maxDailyCount',
            'peakDayLabel',
            'peakDayCount',
            'avgDailyVisits',
            'topDoctors',
            'maxDoctorVisits',
            'totalPatients',
            'totalBeds',
            'occupiedBeds',
            'occupancyRate',
            'newPatientsCount',
            'reportAppointments',
            'exportFrom',
            'exportTo'
        ));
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
