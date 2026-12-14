@extends('layouts.app')

@section('title', 'Consultation Record | QMS Clinical')

@section('header_title', 'Consultation Record')

@section('content')
  @php
    $patientName = $appointment->patient?->user?->full_name ?? 'Unknown Patient';
    $doctorName = $appointment->doctor?->user?->full_name ?? 'Doctor';
    $backUrl = $isOwnWorkspace ? route('doctors.index') : route('doctors.show', $doctor);
  @endphp

  <!-- RECORD HEADER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Completed Consultation</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">{{ $patientName }}</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        {{ $appointment->scheduled_at->format('M d, Y · H:i') }} ·
        Dr. {{ $doctorName }} · {{ $appointment->doctor?->department?->name ?? 'General Medicine' }}
      </p>
    </div>

    <a
      href="{{ $backUrl }}"
      class="px-4 py-2 rounded-lg bg-[#14241E] text-white text-xs font-semibold hover:bg-[#1E352C] transition"
    >
      Back to Doctors
    </a>
  </div>

  <!-- PATIENT & VISIT SUMMARY -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <p class="text-[11px] font-semibold text-[#6E716A]">Patient</p>
      <p class="text-lg font-bold text-[#1C1C1B] mt-1">{{ $patientName }}</p>
      <p class="text-[11px] text-[#6E716A] mt-0.5">{{ $appointment->patient?->user?->email ?? 'No contact email' }}</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <p class="text-[11px] font-semibold text-[#6E716A]">Medical Record Number</p>
      <p class="text-lg font-bold text-[#1C1C1B] mt-1 font-mono">{{ $appointment->patient?->mrn ?? 'N/A' }}</p>
      <p class="text-[11px] text-[#6E716A] mt-0.5">{{ ucfirst($appointment->type) }} appointment</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <p class="text-[11px] font-semibold text-[#6E716A]">Queue Ticket</p>
      <p class="text-lg font-bold text-[#1C1C1B] mt-1 font-mono">#{{ sprintf('%02d', $appointment->queue_number) }}</p>
      <p class="text-[11px] text-[#6E716A] mt-0.5">{{ $appointment->duration_minutes ?? 15 }} minute consultation</p>
    </div>
  </div>

  <!-- CLINICAL RECORD -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white p-6 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-bold text-[#1C1C1B]">Verdict</h3>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Diagnosis</span>
      </div>
      <p class="text-sm font-semibold text-[#1C1C1B]">
        {{ $appointment->diagnosis ?: 'No verdict recorded.' }}
      </p>
    </div>

    <div class="bg-white p-6 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-bold text-[#1C1C1B]">Prescription</h3>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F3F1EA] text-[#1C1C1B]">Medication</span>
      </div>

      @if($appointment->prescription?->notes)
        <p class="text-sm font-semibold text-[#1C1C1B] whitespace-pre-line">{{ $appointment->prescription->notes }}</p>
      @endif

      @if($appointment->prescription?->items->isNotEmpty())
        <ul class="mt-3 space-y-2">
          @foreach($appointment->prescription->items as $item)
            <li class="p-2.5 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-xs">
              <p class="font-bold text-[#1C1C1B]">{{ $item->medicine?->name ?? 'Medicine' }}</p>
              <p class="text-[11px] text-[#6E716A]">
                {{ $item->dosage }} · {{ $item->frequency }} · {{ $item->duration_days }} days
                @if($item->instructions)
                  · {{ $item->instructions }}
                @endif
              </p>
            </li>
          @endforeach
        </ul>
      @endif

      @if(! $appointment->prescription || (! $appointment->prescription->notes && $appointment->prescription->items->isEmpty()))
        <p class="text-sm text-[#6E716A]">No prescription recorded.</p>
      @endif
    </div>
  </div>

  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD]">
    <div class="flex items-center justify-between mb-3">
      <h3 class="text-sm font-bold text-[#1C1C1B]">Description</h3>
      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F3F1EA] text-[#1C1C1B]">Clinical Notes</span>
    </div>
    <p class="text-sm text-[#1C1C1B] whitespace-pre-line">
      {{ $appointment->notes ?: 'No description recorded.' }}
    </p>
  </div>

  <!-- PATIENT APPOINTMENT HISTORY -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-4 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-bold text-[#1C1C1B]">Patient Appointment History</h3>
        <p class="text-[11px] text-[#6E716A]">All visits recorded for {{ $patientName }}, newest first.</p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $patientHistory->count() }} {{ \Illuminate\Support\Str::plural('Visit', $patientHistory->count()) }}
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="p-3.5">Visit</th>
            <th class="p-3.5">Doctor</th>
            <th class="p-3.5">Type</th>
            <th class="p-3.5">Status</th>
            <th class="p-3.5">Verdict</th>
            <th class="p-3.5">Prescription</th>
            <th class="p-3.5 text-right">Record</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E6E4DD]">
          @forelse($patientHistory as $visit)
            @php
              $isCurrentVisit = $visit->is($appointment);
              $badgeClasses = match($visit->status) {
                'in_progress', 'completed' => 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]',
                'cancelled', 'no_show' => 'bg-[#F9EAEA] text-[#8B2626] border-[#EFC7C7]',
                'waiting' => 'bg-[#FDF6B2] text-[#723B13] border-[#FCE96A]',
                default => 'bg-[#F9F8F4] text-[#6E716A] border-[#E6E4DD]',
              };
              $canOpenRecord = $visit->status === 'completed' && $visit->doctor_id === $doctor->id;
            @endphp
            <tr class="{{ $isCurrentVisit ? 'bg-[#F9F8F4]' : 'hover:bg-[#F9F8F4]' }} transition">
              <td class="p-3.5">
                <p class="font-bold text-[#1C1C1B]">{{ $visit->scheduled_at->format('M d, Y') }}</p>
                <p class="text-[11px] text-[#6E716A]">
                  {{ $visit->scheduled_at->format('H:i') }}
                  @if($isCurrentVisit)
                    · <span class="font-semibold text-[#14241E]">Current record</span>
                  @endif
                </p>
              </td>
              <td class="p-3.5">
                <p class="font-medium text-[#1C1C1B]">{{ $visit->doctor?->user?->full_name ?? 'Unknown Doctor' }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $visit->doctor?->department?->name ?? 'General Medicine' }}</p>
              </td>
              <td class="p-3.5">
                <span class="capitalize font-medium text-[#1C1C1B]">{{ $visit->type }}</span>
              </td>
              <td class="p-3.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeClasses }} capitalize">
                  {{ str_replace('_', ' ', $visit->status) }}
                </span>
              </td>
              <td class="p-3.5">
                <p class="font-medium text-[#1C1C1B]">{{ \Illuminate\Support\Str::limit($visit->diagnosis ?: '—', 60) }}</p>
              </td>
              <td class="p-3.5">
                <p class="text-[11px] text-[#6E716A]">{{ \Illuminate\Support\Str::limit($visit->prescription?->notes ?: '—', 60) }}</p>
              </td>
              <td class="p-3.5 text-right">
                @if($isCurrentVisit)
                  <span class="text-[11px] font-semibold text-[#6E716A]">Viewing</span>
                @elseif($canOpenRecord)
                  <a
                    href="{{ route('doctors.appointments.show', [$doctor, $visit]) }}"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#14241E] text-white hover:bg-[#1E352C] transition"
                  >
                    Open
                  </a>
                @else
                  <span class="text-[11px] text-[#6E716A]">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="p-6 text-center text-[#6E716A]">
                No appointments recorded for this patient.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
