<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BedAssignment;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->canAccessDashboardSection(), 403, 'Only administrators can access the Dashboard.');
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $fromInput = $request->input('from');
        $toInput = $request->input('to');
        $searchInput = trim((string) $request->input('search', ''));
        $roleInput = strtolower(trim((string) $request->input('role', 'all')));

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : null;
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : null;

        if ($fromDate && $toDate && $fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $hasDateFilter = (bool) ($fromDate || $toDate);

        // Determine the best date column on appointments
        $appointmentDateCol = null;
        if (Schema::hasTable('appointments')) {
            foreach (['scheduled_at', 'appointment_date', 'date', 'created_at'] as $col) {
                if (Schema::hasColumn('appointments', $col)) {
                    $appointmentDateCol = $col;
                    break;
                }
            }
        }

        // Helper to apply date bounds cleanly
        $applyDateRange = function ($query, string $column) use ($fromDate, $toDate) {
            if ($fromDate && $toDate) {
                $query->whereBetween($column, [$fromDate, $toDate]);
            } elseif ($fromDate) {
                $query->where($column, '>=', $fromDate);
            } elseif ($toDate) {
                $query->where($column, '<=', $toDate);
            }

            return $query;
        };

        // Total users count
        $usersCountQuery = User::query();
        if ($hasDateFilter) {
            $applyDateRange($usersCountQuery, 'created_at');
        }
        $totalEntriesCount = $usersCountQuery->count();
        $entries = collect();

        // Patients count
        $patientsQuery = Patient::query();
        if ($hasDateFilter && Schema::hasColumn('patients', 'created_at')) {
            $applyDateRange($patientsQuery, 'created_at');
        }
        $totalPatients = $patientsQuery->count();

        // Appointments query & operational status breakdown
        $appointmentsQuery = Appointment::query();
        if ($hasDateFilter && $appointmentDateCol) {
            $applyDateRange($appointmentsQuery, $appointmentDateCol);
        }
        $activeAppointments = (clone $appointmentsQuery)->count();

        $completedAppointments = 0;
        $cancelledAppointments = 0;
        $pendingAppointments = 0;

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'status')) {
            $statusCounts = (clone $appointmentsQuery)
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->mapWithKeys(fn ($count, $status) => [strtolower((string) $status) => (int) $count]);

            $completedAppointments = ($statusCounts['completed'] ?? 0) + ($statusCounts['done'] ?? 0);
            $cancelledAppointments = ($statusCounts['cancelled'] ?? 0) + ($statusCounts['canceled'] ?? 0);
            $pendingAppointments = ($statusCounts['pending'] ?? 0)
                + ($statusCounts['scheduled'] ?? 0)
                + ($statusCounts['waiting'] ?? 0)
                + ($statusCounts['checked_in'] ?? 0)
                + ($statusCounts['in_progress'] ?? 0);
        }

        // Bed assignments count
        $bedsQuery = BedAssignment::query()->whereNull('discharged_at');
        if ($hasDateFilter && Schema::hasColumn('bed_assignments', 'assigned_at')) {
            $applyDateRange($bedsQuery, 'assigned_at');
        } elseif ($hasDateFilter && Schema::hasColumn('bed_assignments', 'created_at')) {
            $applyDateRange($bedsQuery, 'created_at');
        }
        $activeBeds = $bedsQuery->count();

        // Recent / Upcoming Appointments snapshot (up to 5)
        $upcomingAppointments = collect();
        if (Schema::hasTable('appointments')) {
            $recentApptsQuery = Appointment::query()->with(['patient.user', 'doctor.user']);
            if ($hasDateFilter && $appointmentDateCol) {
                $applyDateRange($recentApptsQuery, $appointmentDateCol);
            }
            if (Schema::hasColumn('appointments', 'status')) {
                $recentApptsQuery->whereNotIn('status', ['cancelled', 'canceled']);
            }
            $orderCol = $appointmentDateCol ?? 'id';
            $upcomingAppointments = $recentApptsQuery
                ->orderByDesc($orderCol)
                ->take(5)
                ->get();
        }

        // Traffic Volume (hourly slots 9:00 - 19:00 + off-hours), Patient Status bars & Source tiles
        $trafficHours = ['9:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', 'Other'];
        $trafficVolume = array_fill_keys($trafficHours, 0);

        $patientStatusBreakdown = [
            'Complete' => $completedAppointments,
            'Waiting' => 0,
            'In Room' => 0,
            'No-show' => 0,
            'Cancelled' => $cancelledAppointments,
        ];

        $sourceBreakdown = [
            'appointments' => $activeAppointments,
            'walk_ins' => 0,
        ];

        if (Schema::hasTable('appointments')) {
            $allFilteredAppointments = (clone $appointmentsQuery)->get();

            if (Schema::hasColumn('appointments', 'status')) {
                $waitingCount = 0;
                $inRoomCount = 0;
                $noShowCount = 0;

                foreach ($allFilteredAppointments as $appt) {
                    $st = strtolower(trim((string) ($appt->status ?? '')));
                    if (in_array($st, ['pending', 'scheduled', 'checked_in', 'waiting'], true)) {
                        $waitingCount++;
                    } elseif (in_array($st, ['in_progress', 'in_room', 'called_in', 'active'], true)) {
                        $inRoomCount++;
                    } elseif (in_array($st, ['no_show', 'no-show', 'noshow', 'missed'], true)) {
                        $noShowCount++;
                    }
                }

                $patientStatusBreakdown['Waiting'] = $waitingCount;
                $patientStatusBreakdown['In Room'] = $inRoomCount;
                $patientStatusBreakdown['No-show'] = $noShowCount;
            }

            // Hourly Traffic Volume across 9:00 - 19:00 (+ off-hours)
            if ($appointmentDateCol) {
                foreach ($allFilteredAppointments as $appt) {
                    $rawTime = $appt->{$appointmentDateCol} ?? null;
                    if ($rawTime) {
                        $hourLabel = Carbon::parse($rawTime)->format('G').':00';
                        if (array_key_exists($hourLabel, $trafficVolume)) {
                            $trafficVolume[$hourLabel]++;
                        } else {
                            $trafficVolume['Other']++;
                        }
                    }
                }
            }

            // Source breakdown: Scheduled Appointments vs Walk-Ins
            $sourceCol = null;
            foreach (['source', 'booking_source', 'visit_type', 'type'] as $candidate) {
                if (Schema::hasColumn('appointments', $candidate)) {
                    $sourceCol = $candidate;
                    break;
                }
            }

            if ($sourceCol) {
                $walkIns = 0;
                $scheduledAppts = 0;
                foreach ($allFilteredAppointments as $appt) {
                    $src = strtolower(trim((string) ($appt->{$sourceCol} ?? '')));
                    if (in_array($src, ['walk_in', 'walk-in', 'walkin'], true)) {
                        $walkIns++;
                    } else {
                        $scheduledAppts++;
                    }
                }
                $sourceBreakdown['appointments'] = $scheduledAppts;
                $sourceBreakdown['walk_ins'] = $walkIns;
            }
        }

        // Traffic insights: peak hour and average visits per slot
        $totalTrafficVisits = array_sum($trafficVolume);
        $maxHourVisits = max($trafficVolume);
        $peakHour = 'None';
        if ($maxHourVisits > 0) {
            foreach ($trafficVolume as $hourSlot => $slotCount) {
                if ($slotCount === $maxHourVisits) {
                    $peakHour = $hourSlot;
                    break;
                }
            }
        }
        $slotCountTotal = max(1, count($trafficVolume));
        $avgVisitsPerSlot = round($totalTrafficVisits / $slotCountTotal, 1);

        $trafficInsights = [
            'peak_hour' => $peakHour,
            'peak_count' => $maxHourVisits,
            'avg_per_slot' => $avgVisitsPerSlot,
        ];

        // Latest sessions map
        $latestSessions = collect();
        if (Schema::hasTable('sessions')) {
            $latestSessions = DB::table('sessions')
                ->whereNotNull('user_id')
                ->orderByDesc('last_activity')
                ->get()
                ->keyBy('user_id');
        }

        $filters = [
            'from' => $fromDate ? $fromDate->toDateString() : '',
            'to' => $toDate ? $toDate->toDateString() : '',
            'search' => $searchInput,
            'role' => $roleInput ?: 'all',
            'active' => $hasDateFilter || $searchInput !== '' || ($roleInput !== '' && $roleInput !== 'all'),
        ];

        $activeBroadcast = Cache::get('qms_active_broadcast');

        return view('dashboard', compact(
            'totalPatients',
            'activeAppointments',
            'completedAppointments',
            'cancelledAppointments',
            'pendingAppointments',
            'activeBeds',
            'upcomingAppointments',
            'trafficVolume',
            'trafficInsights',
            'patientStatusBreakdown',
            'sourceBreakdown',
            'entries',
            'totalEntriesCount',
            'latestSessions',
            'filters',
            'activeBroadcast'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->ensureAdmin($request);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $fromInput = $request->input('from');
        $toInput = $request->input('to');
        $searchInput = trim((string) $request->input('search', ''));
        $roleInput = strtolower(trim((string) $request->input('role', 'all')));

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : null;
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : null;

        if ($fromDate && $toDate && $fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $entriesQuery = User::query()->latest();
        if ($fromDate && $toDate) {
            $entriesQuery->whereBetween('created_at', [$fromDate, $toDate]);
        } elseif ($fromDate) {
            $entriesQuery->where('created_at', '>=', $fromDate);
        } elseif ($toDate) {
            $entriesQuery->where('created_at', '<=', $toDate);
        }

        if ($searchInput !== '') {
            $entriesQuery->where(function ($q) use ($searchInput) {
                $like = '%'.$searchInput.'%';
                foreach (['full_name', 'first_name', 'last_name', 'name', 'email'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $q->orWhere($col, 'like', $like);
                    }
                }
            });
        }

        if ($roleInput !== '' && $roleInput !== 'all' && Schema::hasColumn('users', 'role')) {
            if ($roleInput === 'staff') {
                $entriesQuery->whereIn('role', ['admin', 'doctor', 'nurse', 'receptionist', 'staff']);
            } elseif ($roleInput === 'patient') {
                $entriesQuery->where('role', 'patient');
            } else {
                $entriesQuery->where('role', $roleInput);
            }
        }

        $entries = $entriesQuery->get();
        $filename = 'qms-dashboard-report-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($entries, $fromInput, $toInput, $roleInput) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['QMS Clinical Operations Report']);
            fputcsv($handle, ['Generated At', now()->toDateTimeString()]);
            fputcsv($handle, ['Date Window', ($fromInput ?: 'All').' to '.($toInput ?: 'Present')]);
            fputcsv($handle, ['Role Filter', strtoupper($roleInput ?: 'all')]);
            fputcsv($handle, []);
            fputcsv($handle, ['ID', 'Name', 'Email', 'Role', 'Registered At']);

            foreach ($entries as $user) {
                $name = $user->full_name
                    ?? trim(($user->first_name ?? '').' '.($user->last_name ?? ''))
                    ?: ($user->name ?? 'User #'.$user->id);

                fputcsv($handle, [
                    $user->id,
                    $name,
                    $user->email ?? '',
                    $user->role ?? 'user',
                    $user->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function broadcast(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:280'],
        ]);

        $user = $request->user();
        $sender = $user?->full_name
            ?? $user?->name
            ?? 'Charge Station';

        $expiresAt = now()->addHours(12);

        Cache::put('qms_active_broadcast', [
            'message' => trim($validated['message']),
            'sender' => $sender,
            'sent_at' => now()->format('H:i'),
            'expires_at' => $expiresAt->format('H:i'),
        ], $expiresAt);

        return redirect()->route('dashboard')->with('status', 'Clinic alert broadcast to all active stations.');
    }

    public function dismissBroadcast(Request $request)
    {
        $this->ensureAdmin($request);

        Cache::forget('qms_active_broadcast');

        return redirect()->route('dashboard');
    }
}
