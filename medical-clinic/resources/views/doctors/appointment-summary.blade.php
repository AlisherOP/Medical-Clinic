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
@endsection
