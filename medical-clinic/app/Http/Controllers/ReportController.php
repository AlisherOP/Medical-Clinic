<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        abort_unless(
            $request->user()?->canAccessAnalyticsSection(),
            403,
            'Only administrators and doctors can export analytics reports.'
        );

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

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
        $filename = 'qms-clinical-report-'.$fromDate->toDateString().'-to-'.$toDate->toDateString().'.csv';

        return response()->streamDownload(function () use ($appointments, $fromDate, $toDate, $apptDateCol) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['QMS Clinical Operations Summary Report']);
            fputcsv($handle, ['Reporting Window', $fromDate->toDateString().' to '.$toDate->toDateString()]);
            fputcsv($handle, ['Generated At', now()->toDateTimeString()]);
            fputcsv($handle, []);
            fputcsv($handle, ['Appointment ID', 'Date & Time', 'Patient', 'Doctor', 'Status']);

            foreach ($appointments as $appt) {
                $rawDate = $apptDateCol ? ($appt->{$apptDateCol} ?? null) : $appt->created_at;
                $dateStr = $rawDate ? Carbon::parse($rawDate)->format('Y-m-d H:i') : 'Unscheduled';

                $patientName = $appt->patient?->user?->full_name
                    ?? ($appt->patient?->user ? trim(($appt->patient->user->first_name ?? '').' '.($appt->patient->user->last_name ?? '')) : null)
                    ?: ($appt->patient_id ? 'Patient #'.$appt->patient_id : 'Walk-in');

                $doctorName = $appt->doctor?->user?->full_name
                    ? ('Dr. '.$appt->doctor->user->full_name)
                    : ($appt->doctor?->user ? 'Dr. '.trim(($appt->doctor->user->first_name ?? '').' '.($appt->doctor->user->last_name ?? '')) : 'Unassigned');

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
