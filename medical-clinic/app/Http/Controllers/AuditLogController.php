<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BedAssignment;
use App\Models\Invoice;
use App\Models\Operation;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            $request->user()?->canAccessAuditLogsSection(),
            403,
            'Only administrators can access Audit Logs.'
        );

        $category = strtolower(trim((string) $request->input('category', 'all')));
        if (! in_array($category, ['all', 'appointments', 'users', 'beds', 'billing'], true)) {
            $category = 'all';
        }

        $search = trim((string) $request->input('q', ''));
        $events = collect();

        // 1. User Registry Events
        if (Schema::hasTable('users')) {
            $users = User::orderByDesc('id')->take(30)->get();
            foreach ($users as $user) {
                $fullName = $user->full_name
                    ?? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))
                    ?: ($user->email ?? ('User #' . $user->id));
                $role = ucfirst((string) ($user->role ?? 'user'));
                $timestamp = $user->updated_at ?? $user->created_at ?? now();
                $isUpdated = $user->created_at && $user->updated_at && $user->updated_at->gt($user->created_at->copy()->addMinute());

                $events->push([
                    'id' => 'USR-' . $user->id,
                    'category' => 'users',
                    'category_label' => 'Users & Access',
                    'action' => $isUpdated ? 'Account Updated' : 'Account Registered',
                    'actor' => $fullName,
                    'details' => "Role: {$role}" . ($user->email ? " · {$user->email}" : ''),
                    'status' => $role,
                    'badge_class' => 'bg-[#EEF2EC] text-[#14241E]',
                    'timestamp' => Carbon::parse($timestamp),
                ]);
            }
        }

        // 2. Appointment Lifecycle Events
        if (Schema::hasTable('appointments')) {
            $appointments = Appointment::with(['patient.user', 'doctor.user'])
                ->orderByDesc('updated_at')
                ->take(40)
                ->get();

            foreach ($appointments as $appt) {
                $patientName = $appt->patient?->user?->full_name
                    ?? ($appt->patient?->user ? trim(($appt->patient->user->first_name ?? '') . ' ' . ($appt->patient->user->last_name ?? '')) : null)
                    ?: ($appt->patient_id ? 'Patient #' . $appt->patient_id : 'Walk-in');

                $doctorName = $appt->doctor?->user?->full_name
                    ? ('Dr. ' . $appt->doctor->user->full_name)
                    : ($appt->doctor?->user ? 'Dr. ' . trim(($appt->doctor->user->first_name ?? '') . ' ' . ($appt->doctor->user->last_name ?? '')) : 'Unassigned');

                $rawStatus = strtolower(trim((string) ($appt->status ?? 'scheduled')));
                $statusLabel = ucfirst(str_replace('_', ' ', $rawStatus));
                $actionLabel = match ($rawStatus) {
                    'completed', 'done' => 'Appointment Completed',
                    'cancelled', 'canceled' => 'Appointment Cancelled',
                    'in_progress' => 'Consultation Started',
                    'waiting', 'checked_in' => 'Patient Checked In',
                    default => 'Appointment Scheduled',
                };

                $badgeClass = match ($rawStatus) {
                    'completed', 'done' => 'bg-[#EEF2EC] text-[#14241E]',
                    'in_progress' => 'bg-[#EBF5FB] text-[#1B4F72]',
                    'waiting', 'checked_in' => 'bg-[#FDF6B2] text-[#723B13]',
                    'cancelled', 'canceled' => 'bg-[#F9EAEA] text-[#8B2626]',
                    default => 'bg-[#F3F1EA] text-[#1C1C1B]',
                };

                $timestamp = $appt->updated_at ?? $appt->created_at ?? now();

                $events->push([
                    'id' => 'APT-' . $appt->id,
                    'category' => 'appointments',
                    'category_label' => 'Appointments',
                    'action' => $actionLabel,
                    'actor' => $doctorName,
                    'details' => "Patient: {$patientName} · Visit #{$appt->id}",
                    'status' => $statusLabel,
                    'badge_class' => $badgeClass,
                    'timestamp' => Carbon::parse($timestamp),
                ]);
            }
        }

        // 3. Inpatient Bed Assignments & Operations
        if (Schema::hasTable('bed_assignments')) {
            $assignments = BedAssignment::with(['patient.user', 'bed'])
                ->orderByDesc('updated_at')
                ->take(25)
                ->get();

            foreach ($assignments as $ba) {
                $patientName = $ba->patient?->user?->full_name
                    ?? ($ba->patient?->user ? trim(($ba->patient->user->first_name ?? '') . ' ' . ($ba->patient->user->last_name ?? '')) : null)
                    ?: ($ba->patient_id ? 'Patient #' . $ba->patient_id : 'Inpatient');
                $bedLabel = $ba->bed?->bed_number ?? $ba->bed?->name ?? ('Bed #' . ($ba->bed_id ?? $ba->id));
                $isDischarged = ! empty($ba->discharged_at);
                $timestamp = $isDischarged ? $ba->discharged_at : ($ba->assigned_at ?? $ba->updated_at ?? $ba->created_at ?? now());

                $events->push([
                    'id' => 'BED-' . $ba->id,
                    'category' => 'beds',
                    'category_label' => 'Ward & Beds',
                    'action' => $isDischarged ? 'Patient Discharged from Bed' : 'Bed Assigned',
                    'actor' => 'Ward Operations',
                    'details' => "{$patientName} · {$bedLabel}",
                    'status' => $isDischarged ? 'Discharged' : 'Occupied',
                    'badge_class' => $isDischarged ? 'bg-[#F3F1EA] text-[#1C1C1B]' : 'bg-[#EEF2EC] text-[#14241E]',
                    'timestamp' => Carbon::parse($timestamp),
                ]);
            }
        }

        if (Schema::hasTable('operations')) {
            $operations = Operation::orderByDesc('updated_at')->take(20)->get();
            foreach ($operations as $op) {
                $title = $op->title ?? $op->procedure_name ?? $op->name ?? ('Operation #' . $op->id);
                $rawStatus = strtolower(trim((string) ($op->status ?? 'scheduled')));
                $timestamp = $op->updated_at ?? $op->created_at ?? now();

                $events->push([
                    'id' => 'OPR-' . $op->id,
                    'category' => 'beds',
                    'category_label' => 'Ward & Beds',
                    'action' => 'Surgical Schedule Entry',
                    'actor' => 'Surgical Team',
                    'details' => $title,
                    'status' => ucfirst(str_replace('_', ' ', $rawStatus)),
                    'badge_class' => 'bg-[#EBF5FB] text-[#1B4F72]',
                    'timestamp' => Carbon::parse($timestamp),
                ]);
            }
        }

        // 4. Billing & Payments (if records exist)
        if (Schema::hasTable('payments')) {
            $payments = Payment::orderByDesc('updated_at')->take(20)->get();
            foreach ($payments as $pay) {
                $amount = isset($pay->amount) ? ('$' . number_format((float) $pay->amount, 2)) : 'Recorded';
                $method = ucfirst((string) ($pay->payment_method ?? $pay->method ?? 'payment'));
                $timestamp = $pay->paid_at ?? $pay->updated_at ?? $pay->created_at ?? now();

                $events->push([
                    'id' => 'PAY-' . $pay->id,
                    'category' => 'billing',
                    'category_label' => 'Billing',
                    'action' => 'Payment Processed',
                    'actor' => 'Billing Desk',
                    'details' => "{$amount} via {$method}" . ($pay->invoice_id ? " · Invoice #{$pay->invoice_id}" : ''),
                    'status' => ucfirst((string) ($pay->status ?? 'Paid')),
                    'badge_class' => 'bg-[#EEF2EC] text-[#14241E]',
                    'timestamp' => Carbon::parse($timestamp),
                ]);
            }
        } elseif (Schema::hasTable('invoices')) {
            $invoices = Invoice::orderByDesc('updated_at')->take(20)->get();
            foreach ($invoices as $inv) {
                $amount = isset($inv->total_amount) ? ('$' . number_format((float) $inv->total_amount, 2)) : '';
                $timestamp = $inv->updated_at ?? $inv->created_at ?? now();

                $events->push([
                    'id' => 'INV-' . $inv->id,
                    'category' => 'billing',
                    'category_label' => 'Billing',
                    'action' => 'Invoice Recorded',
                    'actor' => 'Billing Desk',
                    'details' => "Invoice #{$inv->id}" . ($amount ? " · {$amount}" : ''),
                    'status' => ucfirst((string) ($inv->status ?? 'Issued')),
                    'badge_class' => 'bg-[#F3F1EA] text-[#1C1C1B]',
                    'timestamp' => Carbon::parse($timestamp),
                ]);
            }
        }

        // Sort newest first
        $allEvents = $events->sortByDesc(fn ($e) => $e['timestamp']->timestamp)->values();

        // Category counts before filtering
        $counts = [
            'all' => $allEvents->count(),
            'appointments' => $allEvents->where('category', 'appointments')->count(),
            'users' => $allEvents->where('category', 'users')->count(),
            'beds' => $allEvents->where('category', 'beds')->count(),
            'billing' => $allEvents->where('category', 'billing')->count(),
        ];

        $todayCount = $allEvents->filter(fn ($e) => $e['timestamp']->isToday())->count();

        // Apply category + search filters
        $filteredEvents = $allEvents
            ->when($category !== 'all', fn ($col) => $col->where('category', $category))
            ->when($search !== '', function ($col) use ($search) {
                $needle = mb_strtolower($search);
                return $col->filter(function ($e) use ($needle) {
                    return str_contains(mb_strtolower($e['id']), $needle)
                        || str_contains(mb_strtolower($e['action']), $needle)
                        || str_contains(mb_strtolower($e['actor']), $needle)
                        || str_contains(mb_strtolower($e['details']), $needle)
                        || str_contains(mb_strtolower($e['status']), $needle);
                });
            })
            ->take(50)
            ->values();

        return view('audit-logs.index', compact(
            'filteredEvents',
            'counts',
            'todayCount',
            'category',
            'search'
        ));
    }
}
