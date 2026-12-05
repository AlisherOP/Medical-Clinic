@extends('layouts.app')

@section('title', $isOwnWorkspace ? 'My Clinical Workspace | QMS Clinical' : 'Doctor Statistics | QMS Clinical')

@section('header_title', $isOwnWorkspace ? 'Doctors' : 'Doctor Statistics')

@section('styles')
<style>
  .doctor-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(20, 36, 30, 0.45);
    backdrop-filter: blur(3px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 50;
  }
  .doctor-modal-overlay.open {
    display: flex;
  }
</style>
@endsection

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
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $totalAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Visits assigned to your practice</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">{{ $isOwnWorkspace ? 'My Patients' : 'Patients' }}</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $totalPatients }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Unique patients under your care</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Today's Schedule</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $todayAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $upcomingAppointments }} upcoming appointments</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Completed Visits</span>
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
    </div>

    <div class="bg-white p-4 rounded-xl border border-[#E6E4DD] flex items-center justify-between">
      <div>
        <p class="text-[11px] font-semibold text-[#6E716A]">In Consultation</p>
        <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $inProgressAppointments }}</p>
      </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-[#E6E4DD] flex items-center justify-between">
      <div>
        <p class="text-[11px] font-semibold text-[#6E716A]">Cancelled Visits</p>
        <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $cancelledAppointments }}</p>
      </div>
    </div>
  </div>

  <!-- APPOINTMENTS TABLE -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-4 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-bold text-[#1C1C1B]">{{ $isOwnWorkspace ? 'My Appointments' : 'Appointments' }}</h3>
        <p class="text-[11px] text-[#6E716A]">Active visits assigned to {{ $isOwnWorkspace ? 'you' : 'this doctor' }}, newest first</p>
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
            <th class="p-3.5 text-right">Actions</th>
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
                @if($appointment->diagnosis || $appointment->notes || $appointment->prescription?->notes)
                  <p class="font-medium text-[#1C1C1B]">{{ \Illuminate\Support\Str::limit($appointment->diagnosis ?: $appointment->notes, 60) }}</p>
                  @if($appointment->diagnosis && $appointment->notes)
                    <p class="text-[11px] text-[#6E716A]">{{ \Illuminate\Support\Str::limit($appointment->notes, 48) }}</p>
                  @endif
                  @if($appointment->prescription?->notes)
                    <p class="text-[11px] text-[#14241E]">Rx: {{ \Illuminate\Support\Str::limit($appointment->prescription->notes, 48) }}</p>
                  @endif
                @else
                  <span class="text-[#A3A89E]">—</span>
                @endif
              </td>
              <td class="p-3.5 text-right">
                @if(! in_array($appointment->status, ['completed', 'cancelled', 'no_show']))
                  <div class="flex items-center justify-end gap-1.5">
                    @if($appointment->isCurrentlyOnLobbyDisplay())
                      <button
                        type="button"
                        data-patient-name="{{ $appointment->patient?->user?->full_name ?? 'Unknown Patient' }}"
                        onclick="openCompleteAppointmentModal({{ $appointment->id }}, this.dataset.patientName)"
                        class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-emerald-700 text-white hover:bg-emerald-800 transition"
                      >
                        Complete
                      </button>
                    @else
                      <button
                        type="button"
                        disabled
                        title="Only appointments currently showing on the Lobby TV Display can be completed."
                        class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#F3F1EA] text-[#A3A89E] border border-[#E6E4DD] cursor-not-allowed"
                      >
                        Complete
                      </button>
                    @endif
                    <button
                      type="button"
                      data-patient-name="{{ $appointment->patient?->user?->full_name ?? 'Unknown Patient' }}"
                      onclick="cancelDoctorAppointment({{ $appointment->id }}, this.dataset.patientName)"
                      class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#F9EAEA] text-[#8B2626] border border-[#EFC7C7] hover:bg-[#F3D5D5] transition"
                    >
                      Cancel
                    </button>
                  </div>
                @else
                  <span class="text-[#A3A89E]">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="p-6 text-center text-[#6E716A]">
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

  <!-- COMPLETED APPOINTMENTS LIST -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-4 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-bold text-[#1C1C1B]">{{ $isOwnWorkspace ? 'My Completed Appointments' : 'Completed Appointments' }}</h3>
        <p class="text-[11px] text-[#6E716A]">Click a patient to open the recorded verdict, description and prescription.</p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $completedVisits->count() }} Completed
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="p-3.5">Completed At</th>
            <th class="p-3.5">Patient</th>
            <th class="p-3.5">MRN</th>
            <th class="p-3.5">Verdict</th>
            <th class="p-3.5">Prescription</th>
            <th class="p-3.5 text-right">Record</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E6E4DD]">
          @forelse($completedVisits as $visit)
            <tr class="hover:bg-[#F9F8F4] transition">
              <td class="p-3.5">
                <p class="font-bold text-[#1C1C1B]">{{ $visit->scheduled_at->format('M d, Y') }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $visit->scheduled_at->format('H:i') }}</p>
              </td>
              <td class="p-3.5">
                <a
                  href="{{ route('doctors.appointments.show', [$doctor, $visit]) }}"
                  class="font-bold text-[#14241E] underline decoration-[#D4DDD0] underline-offset-2 hover:text-[#1E352C]"
                >
                  {{ $visit->patient?->user?->full_name ?? 'Unknown Patient' }}
                </a>
                <p class="text-[11px] text-[#6E716A]">{{ $visit->patient?->user?->email ?? 'No contact email' }}</p>
              </td>
              <td class="p-3.5">
                <span class="inline-block px-2.5 py-1 rounded bg-[#F3F1EA] text-[#475569] font-mono text-[11px] font-semibold border border-[#E2DFD5]">
                  {{ $visit->patient?->mrn ?? 'N/A' }}
                </span>
              </td>
              <td class="p-3.5">
                <p class="font-medium text-[#1C1C1B]">{{ \Illuminate\Support\Str::limit($visit->diagnosis ?: '—', 60) }}</p>
              </td>
              <td class="p-3.5">
                <p class="text-[11px] text-[#6E716A]">{{ \Illuminate\Support\Str::limit($visit->prescription?->notes ?: '—', 60) }}</p>
              </td>
              <td class="p-3.5 text-right">
                <a
                  href="{{ route('doctors.appointments.show', [$doctor, $visit]) }}"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#14241E] text-white hover:bg-[#1E352C] transition"
                >
                  Open
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-6 text-center text-[#6E716A]">
                No completed appointments yet.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- COMPLETE APPOINTMENT MODAL -->
  <div id="completeAppointmentModal" class="doctor-modal-overlay">
    <div class="bg-white rounded-xl border border-[#E6E4DD] max-w-lg w-full p-6 shadow-xl mx-4 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-[#F0EFEA]">
        <div>
          <h3 class="text-lg font-bold text-[#1C1C1B]">Complete Appointment</h3>
          <p class="text-xs text-[#6E716A]">Record the consultation outcome for this patient.</p>
        </div>
        <button type="button" class="text-lg text-[#6E716A] hover:text-[#1C1C1B]" onclick="closeCompleteAppointmentModal()">&times;</button>
      </div>

      <form id="completeAppointmentForm" onsubmit="submitCompleteAppointment(event)" class="space-y-4">
        <input type="hidden" id="complete-appointment-id">
        <div id="complete-appointment-error" class="hidden bg-[#F9EAEA] border border-[#EFC7C7] text-[#8B2626] p-3 rounded-lg text-xs font-semibold"></div>

        <div class="text-xs font-semibold text-[#6E716A]">
          Patient: <span id="complete-appointment-patient" class="text-[#14241E] font-bold"></span>
        </div>

        <div>
          <label for="complete-appointment-verdict" class="block text-xs font-semibold text-[#1C1C1B] mb-1">Verdict *</label>
          <input
            type="text"
            id="complete-appointment-verdict"
            class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-xs text-[#1C1C1B] outline-none focus:border-[#14241E]"
            placeholder="e.g. Acute viral bronchitis"
            required
          >
        </div>

        <div>
          <label for="complete-appointment-description" class="block text-xs font-semibold text-[#1C1C1B] mb-1">Description</label>
          <textarea
            id="complete-appointment-description"
            rows="3"
            class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-xs text-[#1C1C1B] outline-none focus:border-[#14241E]"
            placeholder="Consultation findings, advice and follow-up plan..."
          ></textarea>
        </div>

        <div>
          <label for="complete-appointment-medicine" class="block text-xs font-semibold text-[#1C1C1B] mb-1">Prescribed Medicine</label>
          <textarea
            id="complete-appointment-medicine"
            rows="2"
            class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-xs text-[#1C1C1B] outline-none focus:border-[#14241E]"
            placeholder="e.g. Amoxicillin 500mg, three times daily for 7 days"
          ></textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#F0EFEA]">
          <button type="button" class="px-3.5 py-2 rounded-lg bg-white border border-[#E6E4DD] font-semibold text-xs text-[#1C1C1B] hover:bg-[#F9F8F4] transition" onclick="closeCompleteAppointmentModal()">Cancel</button>
          <button type="submit" id="complete-appointment-submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white font-semibold text-xs hover:bg-emerald-800 transition">Save &amp; Complete</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('scripts')
<script>
  const completeAppointmentBaseUrl = @js(url('/appointments'));
  const doctorCsrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  function openCompleteAppointmentModal(id, patientName) {
    document.getElementById('complete-appointment-id').value = id;
    document.getElementById('complete-appointment-patient').textContent = patientName;
    document.getElementById('complete-appointment-verdict').value = '';
    document.getElementById('complete-appointment-description').value = '';
    document.getElementById('complete-appointment-medicine').value = '';
    document.getElementById('complete-appointment-error').classList.add('hidden');
    document.getElementById('completeAppointmentModal').classList.add('open');
  }

  function closeCompleteAppointmentModal() {
    document.getElementById('completeAppointmentModal').classList.remove('open');
  }

  async function submitCompleteAppointment(event) {
    event.preventDefault();

    const id = document.getElementById('complete-appointment-id').value;
    const errorBox = document.getElementById('complete-appointment-error');
    const submitButton = document.getElementById('complete-appointment-submit');
    const verdict = document.getElementById('complete-appointment-verdict').value.trim();

    if (!verdict) {
      errorBox.textContent = 'Please enter the verdict before completing the appointment.';
      errorBox.classList.remove('hidden');
      return;
    }

    errorBox.classList.add('hidden');
    submitButton.disabled = true;
    submitButton.textContent = 'Saving...';

    try {
      const response = await fetch(`${completeAppointmentBaseUrl}/${id}/complete`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': doctorCsrfToken,
        },
        body: JSON.stringify({
          diagnosis: verdict,
          notes: document.getElementById('complete-appointment-description').value.trim(),
          prescribed_medicine: document.getElementById('complete-appointment-medicine').value.trim(),
        }),
      });

      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        const validationMessage = data.errors
          ? Object.values(data.errors).flat().join(' ')
          : (data.message || 'Unable to complete the appointment.');
        throw new Error(validationMessage);
      }

      window.location.reload();
    } catch (error) {
      errorBox.textContent = error.message;
      errorBox.classList.remove('hidden');
      submitButton.disabled = false;
      submitButton.textContent = 'Save & Complete';
    }
  }

  async function cancelDoctorAppointment(id, patientName) {
    if (!window.confirm(`Cancel the appointment for ${patientName}? This cannot be undone.`)) {
      return;
    }

    try {
      const response = await fetch(`${completeAppointmentBaseUrl}/${id}/cancel`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': doctorCsrfToken,
        },
        body: JSON.stringify({ reason: 'Cancelled by doctor' }),
      });

      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        const validationMessage = data.errors
          ? Object.values(data.errors).flat().join(' ')
          : (data.message || 'Unable to cancel the appointment.');
        throw new Error(validationMessage);
      }

      window.location.reload();
    } catch (error) {
      window.alert(error.message);
    }
  }
</script>
@endsection
