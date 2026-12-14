@extends('layouts.app')

@section('title', 'Consultation Record | QMS Clinical')

@section('header_title', 'Consultation Record')

@section('styles')
<style>
  .history-modal-overlay {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    margin: 0;
    background: rgba(20, 36, 30, 0.45);
    -webkit-backdrop-filter: blur(3px);
    backdrop-filter: blur(3px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
  }
  .history-modal-overlay.open {
    display: flex;
  }
</style>
@endsection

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
            @endphp
            <tr
              class="cursor-pointer {{ $isCurrentVisit ? 'bg-[#F9F8F4]' : 'hover:bg-[#F9F8F4]' }} transition"
              role="button"
              tabindex="0"
              onclick="openHistoryModal('history-modal-{{ $visit->id }}')"
              onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openHistoryModal('history-modal-{{ $visit->id }}'); }"
            >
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
                <button
                  type="button"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#14241E] text-white hover:bg-[#1E352C] transition"
                  onclick="event.stopPropagation(); openHistoryModal('history-modal-{{ $visit->id }}')"
                >
                  View
                </button>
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

@section('modals')
  <!-- APPOINTMENT DETAIL MODALS -->
  @foreach($patientHistory as $visit)
    @php
      $modalBadgeClasses = match($visit->status) {
        'in_progress', 'completed' => 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]',
        'cancelled', 'no_show' => 'bg-[#F9EAEA] text-[#8B2626] border-[#EFC7C7]',
        'waiting' => 'bg-[#FDF6B2] text-[#723B13] border-[#FCE96A]',
        default => 'bg-[#F9F8F4] text-[#6E716A] border-[#E6E4DD]',
      };
    @endphp

    <div
      id="history-modal-{{ $visit->id }}"
      class="history-modal-overlay"
      onclick="if (event.target === this) closeHistoryModal()"
    >
      <div class="bg-white rounded-xl border border-[#E6E4DD] max-w-2xl w-full mx-4 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-start justify-between gap-4 p-5 border-b border-[#E6E4DD]">
          <div>
            <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Appointment Details</p>
            <h3 class="text-lg font-bold text-[#1C1C1B]">{{ $patientName }}</h3>
            <p class="text-xs text-[#6E716A] mt-0.5">
              {{ $visit->scheduled_at->format('M d, Y · H:i') }} ·
              Dr. {{ $visit->doctor?->user?->full_name ?? 'Unknown Doctor' }}
            </p>
          </div>
          <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $modalBadgeClasses }} capitalize">
              {{ str_replace('_', ' ', $visit->status) }}
            </span>
            <button
              type="button"
              class="w-8 h-8 rounded-lg text-lg text-[#6E716A] hover:bg-[#F3F1EA] hover:text-[#1C1C1B] transition"
              onclick="closeHistoryModal()"
              aria-label="Close appointment details"
            >
              &times;
            </button>
          </div>
        </div>

        <div class="p-5 space-y-4">
          <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="p-3 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
              <p class="text-[10px] font-semibold uppercase tracking-wide text-[#6E716A]">Date</p>
              <p class="text-xs font-bold text-[#1C1C1B] mt-1">{{ $visit->scheduled_at->format('M d, Y') }}</p>
              <p class="text-[11px] text-[#6E716A]">{{ $visit->scheduled_at->format('H:i') }}</p>
            </div>
            <div class="p-3 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
              <p class="text-[10px] font-semibold uppercase tracking-wide text-[#6E716A]">Doctor</p>
              <p class="text-xs font-bold text-[#1C1C1B] mt-1">{{ $visit->doctor?->user?->full_name ?? 'Unknown Doctor' }}</p>
              <p class="text-[11px] text-[#6E716A]">{{ $visit->doctor?->department?->name ?? 'General Medicine' }}</p>
            </div>
            <div class="p-3 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
              <p class="text-[10px] font-semibold uppercase tracking-wide text-[#6E716A]">Type</p>
              <p class="text-xs font-bold text-[#1C1C1B] mt-1 capitalize">{{ $visit->type }}</p>
              <p class="text-[11px] text-[#6E716A]">{{ $visit->duration_minutes ?? 15 }} minute consultation</p>
            </div>
            <div class="p-3 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
              <p class="text-[10px] font-semibold uppercase tracking-wide text-[#6E716A]">Queue Ticket</p>
              <p class="text-xs font-bold text-[#1C1C1B] mt-1 font-mono">#{{ sprintf('%02d', $visit->queue_number) }}</p>
              <p class="text-[11px] text-[#6E716A]">{{ $visit->patient?->mrn ?? 'N/A' }}</p>
            </div>
          </div>

          <div>
            <h4 class="text-xs font-bold text-[#1C1C1B] mb-1.5">Verdict</h4>
            <p class="text-sm font-semibold text-[#1C1C1B]">{{ $visit->diagnosis ?: 'No verdict recorded.' }}</p>
          </div>

          <div>
            <h4 class="text-xs font-bold text-[#1C1C1B] mb-1.5">Description</h4>
            <p class="text-sm text-[#1C1C1B] whitespace-pre-line">{{ $visit->notes ?: 'No description recorded.' }}</p>
          </div>

          <div>
            <h4 class="text-xs font-bold text-[#1C1C1B] mb-1.5">Prescription</h4>

            @if($visit->prescription?->notes)
              <p class="text-sm font-semibold text-[#1C1C1B] whitespace-pre-line">{{ $visit->prescription->notes }}</p>
            @endif

            @if($visit->prescription?->items->isNotEmpty())
              <ul class="mt-2 space-y-2">
                @foreach($visit->prescription->items as $item)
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

            @if(! $visit->prescription || (! $visit->prescription->notes && $visit->prescription->items->isEmpty()))
              <p class="text-sm text-[#6E716A]">No prescription recorded.</p>
            @endif
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 p-5 border-t border-[#E6E4DD]">
          <button
            type="button"
            class="px-4 py-2 rounded-lg border border-[#E6E4DD] text-xs font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
            onclick="closeHistoryModal()"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  @endforeach
@endsection

@section('scripts')
<script>
  function openHistoryModal(id) {
    const modal = document.getElementById(id);

    if (modal) {
      modal.classList.add('open');
    }
  }

  function closeHistoryModal() {
    document.querySelectorAll('.history-modal-overlay.open').forEach((modal) => {
      modal.classList.remove('open');
    });
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeHistoryModal();
    }
  });
</script>
@endsection
