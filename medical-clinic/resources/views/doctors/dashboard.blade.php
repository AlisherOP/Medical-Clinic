@extends('layouts.app')

@section('title', $isOwnWorkspace ? 'My Clinical Workspace | QMS Clinical' : 'Doctor Statistics | QMS Clinical')

@section('header_title', $isOwnWorkspace ? 'Doctors' : 'Doctor Statistics')

@section('content')
  @php
    $fromVal = $filters['from'] ?? '';
    $toVal = $filters['to'] ?? '';
    $statusVal = $filters['status'] ?? 'all';
    $searchVal = $filters['search'] ?? '';
    $baseQuery = array_filter([
      'from' => $fromVal ?: null,
      'to' => $toVal ?: null,
      'search' => $searchVal ?: null,
    ]);
    $tabUrl = function (string $status) use ($baseQuery, $workspaceUrl): string {
      $query = $status === 'all' ? $baseQuery : array_merge($baseQuery, ['status' => $status]);

      return $workspaceUrl . ($query ? '?' . http_build_query($query) : '');
    };
    $statusTabs = [
      'all' => 'All Visits',
      'scheduled' => 'Scheduled',
      'waiting' => 'Waiting',
      'in_progress' => 'In Consultation',
      'completed' => 'Completed',
      'cancelled' => 'Cancelled',
    ];
  @endphp

  <!-- OVERVIEW HEADER + DATE RANGE FILTER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Attending Physician Workspace</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">
        Dr. {{ $doctor->user?->full_name ?? 'Doctor' }}
      </h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        {{ $doctor->specialization }} · {{ $doctor->department?->name ?? 'General Medicine' }}
        @if($fromVal !== '' || $toVal !== '')
          · Filtered window:
          <strong class="text-[#1C1C1B]">{{ $fromVal ?: 'Beginning' }}</strong>
          <span>→</span>
          <strong class="text-[#1C1C1B]">{{ $toVal ?: 'Today' }}</strong>
        @endif
      </p>
    </div>

    <form method="GET" action="{{ $workspaceUrl }}" class="flex flex-wrap items-center gap-2 text-xs">
      @if($statusVal !== 'all')
        <input type="hidden" name="status" value="{{ $statusVal }}">
      @endif
      @if($searchVal !== '')
        <input type="hidden" name="search" value="{{ $searchVal }}">
      @endif
      <input
        type="date"
        name="from"
        value="{{ $fromVal }}"
        aria-label="From date"
        class="px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
      >
      <span class="text-[#6E716A]">→</span>
      <input
        type="date"
        name="to"
        value="{{ $toVal }}"
        aria-label="To date"
        class="px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
      >
      <button
        type="submit"
        class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
      >
        Apply Filter
      </button>
    </form>
  </div>

  <!-- PHYSICIAN QUEUE ACTION BANNER -->
  <div class="bg-[#F3F1EA] p-4 rounded-xl border border-[#E2DFD5] flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-[#14241E] text-white flex items-center justify-center text-sm">🩺</div>
      <div>
        <p class="text-xs font-bold text-[#1C1C1B]">{{ $isOwnWorkspace ? 'Your Patient Panel' : 'Doctor Patient Panel' }}</p>
        <p class="text-[11px] text-[#6E716A]">
          {{ $totalAppointments }} appointments and {{ $totalPatients }} patients linked to {{ $isOwnWorkspace ? 'your' : 'this' }} practice.
        </p>
      </div>
    </div>
    <div class="flex items-center gap-2 text-xs">
      <a
        href="{{ $workspaceUrl }}"
        class="px-3.5 py-2 rounded-lg bg-white border border-[#E6E4DD] font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
      >
        Reset Filter
      </a>
      <a
        href="{{ route('appointments.index', array_filter(['date' => now()->toDateString()])) }}"
        class="px-3.5 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
      >
        Open Live Queue
      </a>
    </div>
  </div>

  <!-- PRIMARY KPI METRIC CARDS (4 COLUMNS) -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">{{ $isOwnWorkspace ? 'My Appointments' : 'Appointments' }}</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">All Time</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $totalAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Visits assigned to your practice</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">{{ $isOwnWorkspace ? 'My Patients' : 'Patients' }}</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Panel</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $totalPatients }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Unique patients under your care</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Today's Schedule</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#F3F1EA] text-[#1C1C1B]">Today</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $todayAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $upcomingAppointments }} upcoming appointments</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Completed Visits</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Done</span>
      </div>
      <p class="text-3xl font-bold text-[#14241E]">{{ $completedAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Consultations completed</p>
    </div>
  </div>

  <!-- STATUS SUMMARY ROW (3 COLUMNS) -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white p-4 rounded-xl border border-[#E6E4DD] flex items-center justify-between">
      <div>
        <p class="text-[11px] font-semibold text-[#6E716A]">Scheduled / Waiting</p>
        <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $pendingAppointments }}</p>
      </div>
      <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#FDF6B2] text-[#723B13]">Queue</span>
    </div>

    <div class="bg-white p-4 rounded-xl border border-[#E6E4DD] flex items-center justify-between">
      <div>
        <p class="text-[11px] font-semibold text-[#6E716A]">In Consultation</p>
        <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $inProgressAppointments }}</p>
      </div>
      <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">Active</span>
    </div>

    <div class="bg-white p-4 rounded-xl border border-[#E6E4DD] flex items-center justify-between">
      <div>
        <p class="text-[11px] font-semibold text-[#6E716A]">Cancelled Visits</p>
        <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $cancelledAppointments }}</p>
      </div>
      <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#F9EAEA] text-[#8B2626]">Cancelled</span>
    </div>
  </div>

  <!-- APPOINTMENTS TABLE -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-4 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-bold text-[#1C1C1B]">{{ $isOwnWorkspace ? 'My Appointments' : 'Appointments' }}</h3>
        <p class="text-[11px] text-[#6E716A]">Every visit assigned to {{ $isOwnWorkspace ? 'you' : 'this doctor' }}, newest first</p>
      </div>

      <form method="GET" action="{{ $workspaceUrl }}" class="flex items-center gap-2 text-xs">
        @if($fromVal !== '')
          <input type="hidden" name="from" value="{{ $fromVal }}">
        @endif
        @if($toVal !== '')
          <input type="hidden" name="to" value="{{ $toVal }}">
        @endif
        @if($statusVal !== 'all')
          <input type="hidden" name="status" value="{{ $statusVal }}">
        @endif
        <input
          type="text"
          name="search"
          value="{{ $searchVal }}"
          placeholder="Search patient or MRN..."
          class="px-3 py-1.5 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
        >
        <button
          type="submit"
          class="px-3 py-1.5 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
        >
          Search
        </button>
      </form>
    </div>

    <!-- Status Filter Tabs -->
    <div class="px-4 py-2.5 bg-[#F9F8F4] border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-2 text-xs">
      <div class="flex flex-wrap items-center gap-1.5">
        @foreach($statusTabs as $statusKey => $statusLabel)
          <a
            href="{{ $tabUrl($statusKey) }}"
            class="px-3 py-1 rounded-md font-semibold transition {{ $statusVal === $statusKey ? 'bg-[#14241E] text-white' : 'text-[#6E716A] hover:bg-white' }}"
          >
            {{ $statusLabel }}
          </a>
        @endforeach
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $appointments->count() }} Shown
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="p-3.5">Ticket / Time</th>
            <th class="p-3.5">Patient</th>
            <th class="p-3.5">MRN</th>
            <th class="p-3.5">Type</th>
            <th class="p-3.5">Status</th>
            <th class="p-3.5">Diagnosis / Notes</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E6E4DD]">
          @forelse($appointments as $appointment)
            @php
              $badgeClasses = match($appointment->status) {
                'in_progress' => 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]',
                'completed' => 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]',
                'cancelled', 'no_show' => 'bg-[#F9EAEA] text-[#8B2626] border-[#EFC7C7]',
                'waiting' => 'bg-[#FDF6B2] text-[#723B13] border-[#FCE96A]',
                default => 'bg-[#F9F8F4] text-[#6E716A] border-[#E6E4DD]',
              };
            @endphp
            <tr class="hover:bg-[#F9F8F4] transition">
              <td class="p-3.5">
                <div class="flex items-center gap-2.5">
                  <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#14241E] text-white font-mono font-bold text-[11px]">
                    #{{ sprintf('%02d', $appointment->queue_number) }}
                  </span>
                  <div>
                    <p class="font-bold text-[#1C1C1B]">{{ $appointment->scheduled_at->format('M d, Y') }}</p>
                    <p class="text-[11px] text-[#6E716A]">{{ $appointment->scheduled_at->format('H:i') }} · {{ $appointment->duration_minutes ?? 15 }} mins</p>
                  </div>
                </div>
              </td>
              <td class="p-3.5">
                <p class="font-bold text-[#1C1C1B]">{{ $appointment->patient?->user?->full_name ?? 'Unknown Patient' }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $appointment->patient?->user?->email ?? 'No contact email' }}</p>
              </td>
              <td class="p-3.5">
                <span class="inline-block px-2.5 py-1 rounded bg-[#F3F1EA] text-[#475569] font-mono text-[11px] font-semibold border border-[#E2DFD5]">
                  {{ $appointment->patient?->mrn ?? 'N/A' }}
                </span>
              </td>
              <td class="p-3.5">
                <span class="capitalize font-medium text-[#1C1C1B]">{{ $appointment->type }}</span>
              </td>
              <td class="p-3.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeClasses }} capitalize">
                  {{ str_replace('_', ' ', $appointment->status) }}
                </span>
              </td>
              <td class="p-3.5">
                @if($appointment->diagnosis || $appointment->notes)
                  <p class="font-medium text-[#1C1C1B]">{{ \Illuminate\Support\Str::limit($appointment->diagnosis ?: $appointment->notes, 60) }}</p>
                  @if($appointment->diagnosis && $appointment->notes)
                    <p class="text-[11px] text-[#6E716A]">{{ \Illuminate\Support\Str::limit($appointment->notes, 48) }}</p>
                  @endif
                @else
                  <span class="text-[#A3A89E]">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-6 text-center text-[#6E716A]">
                No appointments match the selected filters.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- PATIENTS TABLE -->
  <div id="patients" class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-4 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-bold text-[#1C1C1B]">{{ $isOwnWorkspace ? 'My Patients' : 'Patients' }}</h3>
        <p class="text-[11px] text-[#6E716A]">Patients who have had at least one appointment with {{ $isOwnWorkspace ? 'you' : 'this doctor' }}</p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $patients->count() }} Patients
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="p-3.5">Patient</th>
            <th class="p-3.5">MRN</th>
            <th class="p-3.5">Blood Group</th>
            <th class="p-3.5">Visits</th>
            <th class="p-3.5">Last Visit</th>
            <th class="p-3.5">Contact</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E6E4DD]">
          @forelse($patients as $patient)
            @php
              $visitInfo = $patientVisits->get($patient->id);
              $lastVisit = $visitInfo?->last_visit ? \Carbon\Carbon::parse($visitInfo->last_visit) : null;
            @endphp
            <tr class="hover:bg-[#F9F8F4] transition">
              <td class="p-3.5">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-full bg-[#14241E] text-white flex items-center justify-center font-bold text-[10px]">
                    {{ strtoupper(mb_substr($patient->user?->first_name ?? 'P', 0, 1) . mb_substr($patient->user?->last_name ?? '', 0, 1)) }}
                  </div>
                  <div>
                    <p class="font-bold text-[#1C1C1B]">{{ $patient->user?->full_name ?? 'Unknown Patient' }}</p>
                    <p class="text-[11px] text-[#6E716A]">{{ ucfirst($patient->user?->gender ?? 'Not specified') }}</p>
                  </div>
                </div>
              </td>
              <td class="p-3.5">
                <span class="inline-block px-2.5 py-1 rounded bg-[#F3F1EA] text-[#475569] font-mono text-[11px] font-semibold border border-[#E2DFD5]">
                  {{ $patient->mrn }}
                </span>
              </td>
              <td class="p-3.5">
                <span class="font-semibold text-[#1C1C1B]">{{ $patient->blood_group ?? '—' }}</span>
              </td>
              <td class="p-3.5">
                <span class="font-bold text-[#1C1C1B]">{{ $visitInfo?->visits ?? 0 }}</span>
              </td>
              <td class="p-3.5">
                <p class="font-medium text-[#1C1C1B]">{{ $lastVisit?->format('M d, Y') ?? '—' }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $lastVisit?->format('H:i') }}</p>
              </td>
              <td class="p-3.5">
                <p class="font-medium text-[#1C1C1B]">{{ $patient->user?->phone ?? '—' }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $patient->user?->email ?? '' }}</p>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-6 text-center text-[#6E716A]">
                No patients match the selected search.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
