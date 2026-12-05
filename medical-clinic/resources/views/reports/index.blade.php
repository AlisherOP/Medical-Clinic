@extends('layouts.app')

@section('title', 'QMS — Clinical Reports')
@section('header_title', 'Clinical Reports')

@section('header_badge')
  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
    {{ $filters['from'] }} → {{ $filters['to'] }}
  </span>
@endsection

@section('header_actions')
  <button
    type="button"
    onclick="window.print()"
    class="px-3.5 py-1.5 rounded-lg bg-white border border-[#E6E4DD] text-xs font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
  >
    Print Report
  </button>
  <a
    href="{{ route('reports.export', ['from' => $filters['from'], 'to' => $filters['to']]) }}"
    class="px-3.5 py-1.5 rounded-lg bg-[#14241E] text-white text-xs font-semibold hover:bg-[#1E352C] transition"
  >
    Export CSV
  </a>
@endsection

@section('content')
  <!-- HEADER + DATE RANGE FILTER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Operational Summaries</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">Clinical Operations Report</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        Appointment throughput, physician workload, and inpatient bed occupancy
      </p>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
      <input
        type="date"
        name="from"
        value="{{ $filters['from'] }}"
        aria-label="From date"
        class="px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
      >
      <span class="text-[#6E716A]">→</span>
      <input
        type="date"
        name="to"
        value="{{ $filters['to'] }}"
        aria-label="To date"
        class="px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
      >
      <button
        type="submit"
        class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
      >
        Generate
      </button>
    </form>
  </div>

  <!-- 4 SUMMARY KPI CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Total Appointments</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Period</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $totalAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $pendingCount }} pending · {{ $cancelledCount }} cancelled</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Completion Rate</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Efficiency</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $completionRate }}%</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $completedCount }} completed · {{ $noShowCount }} no-shows</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">New Patients</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Intake</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $newPatientsCount }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Registered in selected window</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Bed Occupancy</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Live</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $occupancyRate }}%</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $occupiedBeds }} of {{ $totalBeds }} beds occupied</p>
    </div>
  </div>

  <!-- DOCTOR WORKLOAD & APPOINTMENT LOG SPLIT -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Left: Physician Workload Breakdown -->
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
      <div class="border-b border-[#E6E4DD] pb-3">
        <h3 class="text-sm font-bold text-[#1C1C1B]">Physician Workload</h3>
        <p class="text-[11px] text-[#6E716A]">Visits handled during selected period</p>
      </div>

      <div class="space-y-3 text-xs">
        @forelse($doctorWorkload as $doc)
          <div class="p-3 rounded-lg bg-[#F9F8F4] space-y-2">
            <div class="flex items-center justify-between gap-2">
              <div class="min-w-0">
                <p class="font-bold text-[#1C1C1B] truncate">{{ $doc['name'] }}</p>
                <p class="text-[11px] text-[#6E716A] truncate">{{ $doc['specialty'] }}</p>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EEF2EC] text-[#14241E] shrink-0">
                {{ $doc['total'] }} visits
              </span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-[#6E716A]">
              <span>Completed: <strong class="text-[#1C1C1B]">{{ $doc['completed'] }}</strong></span>
              <span>Cancelled: <strong class="text-[#1C1C1B]">{{ $doc['cancelled'] }}</strong></span>
              <span>Rate: <strong class="text-[#14241E]">{{ $doc['rate'] }}%</strong></span>
            </div>
          </div>
        @empty
          <p class="text-[11px] text-[#6E716A] text-center py-4">No physician workload data available.</p>
        @endforelse
      </div>
    </div>

    <!-- Right 2 Columns: Period Appointments Log -->
    <div class="lg:col-span-2 bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
      <div class="flex items-center justify-between border-b border-[#E6E4DD] pb-3">
        <div>
          <h3 class="text-sm font-bold text-[#1C1C1B]">Period Appointment Log</h3>
          <p class="text-[11px] text-[#6E716A]">Showing up to 15 most recent visits in window (Export CSV for full dataset)</p>
        </div>
        <a href="{{ route('appointments.index') }}" class="text-[11px] font-semibold text-[#14241E] hover:underline">
          Queue Board →
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-[#E6E4DD] text-[11px] uppercase tracking-wider text-[#6E716A]">
              <th class="py-2.5 pr-3">Date &amp; Time</th>
              <th class="py-2.5 px-3">Patient</th>
              <th class="py-2.5 px-3">Doctor</th>
              <th class="py-2.5 pl-3 text-right">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#F0EFEA]">
            @forelse($reportAppointments as $appt)
              @php
                $apptCarbon = $appt->scheduled_at ?? $appt->appointment_date ?? $appt->date ?? $appt->created_at;
                $formattedTime = $apptCarbon ? \Carbon\Carbon::parse($apptCarbon)->format('M d, Y H:i') : 'Unscheduled';
                $patientName = $appt->patient?->user?->full_name
                  ?? ($appt->patient?->user ? trim(($appt->patient->user->first_name ?? '') . ' ' . ($appt->patient->user->last_name ?? '')) : null)
                  ?: ($appt->patient_id ? 'Patient #' . $appt->patient_id : 'Walk-in');
                $doctorName = $appt->doctor?->user?->full_name
                  ? ('Dr. ' . $appt->doctor->user->full_name)
                  : ($appt->doctor?->user ? 'Dr. ' . trim(($appt->doctor->user->first_name ?? '') . ' ' . ($appt->doctor->user->last_name ?? '')) : 'Unassigned');
                $rawStatus = strtolower(trim((string) ($appt->status ?? 'scheduled')));
                $statusBg = match($rawStatus) {
                  'completed', 'done' => 'bg-[#EEF2EC] text-[#14241E]',
                  'in_progress' => 'bg-[#EBF5FB] text-[#1B4F72]',
                  'waiting' => 'bg-[#FDF6B2] text-[#723B13]',
                  'cancelled', 'canceled' => 'bg-[#F9EAEA] text-[#8B2626]',
                  default => 'bg-[#F3F1EA] text-[#1C1C1B]',
                };
              @endphp
              <tr class="hover:bg-[#F9F8F4]">
                <td class="py-2.5 pr-3 font-medium text-[#1C1C1B] whitespace-nowrap">{{ $formattedTime }}</td>
                <td class="py-2.5 px-3 font-semibold text-[#1C1C1B]">{{ $patientName }}</td>
                <td class="py-2.5 px-3 text-[#6E716A]">{{ $doctorName }}</td>
                <td class="py-2.5 pl-3 text-right">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold capitalize {{ $statusBg }}">
                    {{ str_replace('_', ' ', $rawStatus) }}
                  </span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="py-6 text-center text-[11px] text-[#6E716A]">
                  No appointments found in the selected reporting window.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection
