@extends('layouts.app')

@section('title', 'QMS — Operational Analytics')
@section('header_title', 'Operational Analytics')

@section('header_badge')
  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
    Last {{ $days }} Days
  </span>
@endsection

@section('header_actions')
  <div class="flex items-center gap-1.5 bg-[#F9F8F4] p-1 rounded-lg border border-[#DCD9CE] text-sm font-semibold">
    @foreach([7, 14, 30] as $range)
      <a
        href="{{ route('analytics.index', ['days' => $range]) }}"
        class="px-3.5 py-1.5 rounded-md transition {{ $days === $range ? 'bg-[#14241E] text-white' : 'text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
      >
        {{ $range }}d
      </a>
    @endforeach
  </div>
  <button
    type="button"
    onclick="window.print()"
    class="px-4 py-2 rounded-lg bg-white border border-[#DCD9CE] text-sm font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition cursor-pointer"
  >
    Print
  </button>
  <a
    href="{{ route('reports.export', ['from' => $exportFrom, 'to' => $exportTo]) }}"
    class="px-4 py-2 rounded-lg bg-[#14241E] text-white text-sm font-semibold hover:bg-[#1E352C] transition"
  >
    Export CSV
  </a>
@endsection

@section('content')
  <!-- HEADER BANNER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4 shadow-2xs">
    <div>
      <p class="text-xs font-bold tracking-widest uppercase text-[#2E6F56] mb-1">Trends &amp; Utilization</p>
      <h2 class="text-3xl font-bold tracking-tight text-[#14241E]">Clinic Analytics</h2>
      <p class="text-sm text-[#5C615B] mt-1">
        Visit velocity, appointment outcomes, peak booking slots, provider distribution, and printable reports
      </p>
    </div>
  </div>

  <!-- TOP METRIC CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Visits ({{ $days }}d)</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Avg {{ $avgDailyVisits }}/day</span>
      </div>
      <p class="text-3xl font-bold tracking-tight text-[#14241E]">{{ $totalVisits }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Peak: {{ $peakDayLabel }} ({{ $peakDayCount }})</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Completion Rate</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Outcomes</span>
      </div>
      <p class="text-3xl font-bold tracking-tight text-[#14241E]">{{ $completionRate }}%</p>
      <p class="text-xs text-[#5C615B] mt-1.5">{{ $completedCount }} completed · {{ $cancellationRate }}% cancelled</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Active Queue</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Pipeline</span>
      </div>
      <p class="text-3xl font-bold tracking-tight text-[#14241E]">{{ $pendingCount }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">{{ $noShowCount }} no-shows in window</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">New Patients</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Intake</span>
      </div>
      <p class="text-3xl font-bold tracking-tight text-[#14241E]">{{ $newPatientsCount }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Registered in selected window</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Ward &amp; Registry</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Capacity</span>
      </div>
      <p class="text-3xl font-bold tracking-tight text-[#14241E]">{{ $occupiedBeds }}/{{ $totalBeds }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">{{ $occupancyRate }}% occupancy · {{ $totalPatients }} patients</p>
    </div>
  </div>

  <!-- MAIN ANALYTICS GRID -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Left 2 Columns: Daily Trend & Recent Log -->
    <div class="lg:col-span-2 space-y-6">
      <!-- Daily Visit Trend -->
      <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] space-y-4 shadow-2xs">
        <div class="flex items-center justify-between border-b border-[#E6E4DD] pb-3.5">
          <div>
            <h3 class="text-base font-bold text-[#14241E]">Daily Appointment Trend</h3>
            <p class="text-xs text-[#5C615B] mt-0.5">Volume across the last {{ $days }} days</p>
          </div>
          <span class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#EEF2EC] text-[#14241E]">
            {{ $totalVisits }} Total
          </span>
        </div>

        <div class="pt-4">
          <div class="h-48 flex items-end gap-1.5 px-1">
            @foreach($dailySeries as $point)
              @php
                $heightPct = $point['count'] > 0 ? max(10, round(($point['count'] / $maxDailyCount) * 100)) : 4;
              @endphp
              <div class="flex-1 flex flex-col items-center justify-end h-full min-w-0 group" title="{{ $point['full_label'] }}: {{ $point['count'] }} visits">
                <span class="text-xs font-bold text-[#1C1C1B] mb-1.5 {{ $point['count'] === 0 ? 'opacity-40' : '' }}">
                  {{ $point['count'] }}
                </span>
                <div
                  class="w-full rounded-t-md transition-all duration-300 {{ $point['count'] > 0 ? 'bg-[#2E6F56] group-hover:bg-[#14241E]' : 'bg-[#ECEAE2]' }}"
                  style="height: {{ $heightPct }}%;"
                ></div>
              </div>
            @endforeach
          </div>

          <div class="flex items-center gap-1.5 px-1 mt-2 border-t border-[#E6E4DD] pt-2">
            @foreach($dailySeries as $point)
              <div class="flex-1 text-center text-xs font-medium text-[#5C615B] truncate">
                {{ $point['label'] }}
              </div>
            @endforeach
          </div>
        </div>
      </div>

      <!-- RECENT APPOINTMENT LOG -->
      <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] space-y-4 shadow-2xs">
        <div class="flex items-center justify-between border-b border-[#E6E4DD] pb-3.5">
          <div>
            <h3 class="text-base font-bold text-[#14241E]">Recent Appointment Log</h3>
            <p class="text-xs text-[#5C615B] mt-0.5">Showing up to 15 most recent visits in the selected window (Export CSV for full dataset)</p>
          </div>
          <a href="{{ route('appointments.index') }}" class="text-xs font-bold text-[#14241E] hover:underline shrink-0">
            Queue Board →
          </a>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="border-b border-[#E6E4DD] text-xs font-bold uppercase tracking-wider text-[#5C615B]">
                <th class="py-3 pr-3">Date &amp; Time</th>
                <th class="py-3 px-3">Patient</th>
                <th class="py-3 px-3">Doctor</th>
                <th class="py-3 pl-3 text-right">Status</th>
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
                <tr class="hover:bg-[#F9F8F4] transition">
                  <td class="py-3.5 pr-3 font-medium text-[#1C1C1B] whitespace-nowrap">{{ $formattedTime }}</td>
                  <td class="py-3.5 px-3 font-semibold text-[#1C1C1B]">{{ $patientName }}</td>
                  <td class="py-3.5 px-3 text-[#5C615B]">{{ $doctorName }}</td>
                  <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold capitalize {{ $statusBg }}">
                      {{ str_replace('_', ' ', $rawStatus) }}
                    </span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="py-8 text-center text-sm text-[#5C615B]">
                    No appointments found in the selected window.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Right Column: Status Breakdown + Top Doctors -->
    <div class="space-y-6">
      <!-- Status Distribution -->
      <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] space-y-4 shadow-2xs">
        <div class="border-b border-[#E6E4DD] pb-3.5">
          <h3 class="text-base font-bold text-[#14241E]">Status Breakdown</h3>
          <p class="text-xs text-[#5C615B] mt-0.5">Share of appointments in window</p>
        </div>

        <div class="space-y-4 text-sm">
          @foreach($statusBreakdown as $item)
            <div class="space-y-1.5">
              <div class="flex items-center justify-between">
                <span class="font-semibold text-[#1C1C1B]">{{ $item['label'] }}</span>
                <span class="font-bold text-[#14241E]">{{ $item['count'] }} <span class="text-xs font-medium text-[#5C615B]">({{ $item['pct'] }}%)</span></span>
              </div>
              <div class="h-2.5 w-full rounded-full bg-[#ECEAE2] overflow-hidden">
                <div class="h-full rounded-full {{ $item['bar_class'] }} transition-all duration-300" style="width: {{ $item['pct'] }}%;"></div>
              </div>
            </div>
          @endforeach
        </div>
      </div>

      <!-- Top Physicians -->
      <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] space-y-4 shadow-2xs">
        <div class="border-b border-[#E6E4DD] pb-3.5">
          <h3 class="text-base font-bold text-[#14241E]">Top Physicians by Visits</h3>
          <p class="text-xs text-[#5C615B] mt-0.5">Highest volume in selected period</p>
        </div>

        <div class="space-y-4 text-sm">
          @forelse($topDoctors as $doc)
            @php
              $docWidth = $doc['total'] > 0 ? max(8, round(($doc['total'] / $maxDoctorVisits) * 100)) : 0;
            @endphp
            <div class="space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-[#1C1C1B] truncate">{{ $doc['name'] }}</span>
                <span class="text-sm font-bold text-[#14241E] shrink-0">{{ $doc['total'] }}</span>
              </div>
              <div class="h-2.5 w-full rounded-full bg-[#ECEAE2] overflow-hidden">
                <div class="h-full rounded-full bg-[#2E6F56] transition-all duration-300" style="width: {{ $docWidth }}%;"></div>
              </div>
              <p class="text-xs text-[#5C615B]">{{ $doc['specialty'] }} · {{ $doc['completed'] }} completed</p>
            </div>
          @empty
            <p class="text-xs text-[#5C615B] text-center py-4">No doctor visit data available.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
