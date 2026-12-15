<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display the clinic-wide Users & Web Entry Log.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canAccessUsersSection(), 403, 'Only administrators can access Users & Entries.');
        
        $searchInput = trim((string) $request->input('search', ''));
        $roleInput = strtolower(trim((string) $request->input('role', 'all')));
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $fromInput = $request->input('from');
        $toInput = $request->input('to');

        $fromDate = $fromInput ? Carbon::parse($fromInput)->startOfDay() : null;
        $toDate = $toInput ? Carbon::parse($toInput)->endOfDay() : null;

        if ($fromDate && $toDate && $fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $query = User::query()->with(['patient', 'doctor.department']);

        if ($fromDate && $toDate) {
            $query->whereBetween('created_at', [$fromDate, $toDate]);
        } elseif ($fromDate) {
            $query->where('created_at', '>=', $fromDate);
        } elseif ($toDate) {
            $query->where('created_at', '<=', $toDate);
        }

        if ($searchInput !== '') {
            $like = '%'.$searchInput.'%';
            $query->where(function ($q) use ($like) {
                $q->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('patient', function ($patientQuery) use ($like) {
                        $patientQuery->where('mrn', 'like', $like);
                    });
            });
        }

        if ($roleInput !== '' && $roleInput !== 'all') {
            if ($roleInput === 'staff') {
                $query->whereIn('role', ['admin', 'doctor', 'nurse', 'receptionist', 'lab_technician', 'pharmacist', 'cashier', 'staff']);
            } elseif ($roleInput === 'patient') {
                $query->where('role', 'patient');
            } else {
                $query->where('role', $roleInput);
            }
        }

        $users = $query->latest('id')->paginate(15)->withQueryString();

        // Active sessions lookup
        $latestSessions = collect();
        $activeNowUserIds = [];
        if (Schema::hasTable('sessions')) {
            $latestSessions = DB::table('sessions')
                ->whereNotNull('user_id')
                ->orderByDesc('last_activity')
                ->get()
                ->keyBy('user_id');

            $activeThreshold = now()->subMinutes(15)->timestamp;
            $activeNowUserIds = $latestSessions
                ->filter(fn ($session) => ($session->last_activity ?? 0) >= $activeThreshold)
                ->keys()
                ->all();
        }

        // Summary counts
        $totalUsersCount = User::count();
        $totalStaffCount = User::whereIn('role', ['admin', 'doctor', 'nurse', 'receptionist', 'lab_technician', 'pharmacist', 'cashier', 'staff'])->count();
        $totalPatientsCount = User::where('role', 'patient')->count();
        $activeNowCount = count($activeNowUserIds);

        return view('users.index', [
            'users' => $users,
            'latestSessions' => $latestSessions,
            'activeNowUserIds' => $activeNowUserIds,
            'stats' => [
                'total' => $totalUsersCount,
                'staff' => $totalStaffCount,
                'patients' => $totalPatientsCount,
                'active_now' => $activeNowCount,
            ],
            'filters' => [
                'search' => $searchInput,
                'role' => $roleInput,
                'from' => $fromInput ?: '',
                'to' => $toInput ?: '',
            ],
        ]);
    }
}
