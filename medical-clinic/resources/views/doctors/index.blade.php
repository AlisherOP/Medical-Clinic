@extends('layouts.app')

@section('title', 'Clinic Doctors Directory | QMS Clinical')

@section('header_title', 'Doctors')

@section('content')
  <!-- OVERVIEW HEADER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Medical Staff &amp; Practice Registry</p>
      <h2 class="text-3xl font-serif-display font-bold text-[#1C1C1B]">Clinic Doctors Directory</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        Attending physicians, departments, and appointment volumes across the clinic.
      </p>
    </div>

    <a
      href="{{ route('appointments.index') }}"
      class="px-4 py-2 rounded-lg bg-[#14241E] text-white text-xs font-semibold hover:bg-[#1E352C] transition"
    >
      Open Live Queue
    </a>
  </div>

  <!-- DIRECTORY BANNER -->
  <div class="bg-[#F3F1EA] p-4 rounded-xl border border-[#E2DFD5] flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-[#14241E] text-white flex items-center justify-center text-sm">🩺</div>
      <div>
        <p class="text-xs font-bold text-[#1C1C1B]">Physician Directory</p>
        <p class="text-[11px] text-[#6E716A]">
          Sign in with a doctor account to open your personal appointments and patient panel.
        </p>
      </div>
    </div>
    <span class="px-3 py-1.5 rounded-lg bg-white border border-[#E6E4DD] text-[11px] font-semibold text-[#1C1C1B] flex items-center gap-1.5">
      <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
      Clinical Staff Active
    </span>
  </div>

  <!-- CLINIC KPI CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Doctors</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Staff</span>
      </div>
      <p class="text-3xl font-serif-display font-bold text-[#1C1C1B]">{{ $totalDoctors }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Registered physicians</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Departments</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Clinical</span>
      </div>
      <p class="text-3xl font-serif-display font-bold text-[#1C1C1B]">{{ $totalDepartments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Specialist departments</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Patients</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Registry</span>
      </div>
      <p class="text-3xl font-serif-display font-bold text-[#1C1C1B]">{{ $totalPatients }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Registered patient records</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Today's Appointments</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#F3F1EA] text-[#1C1C1B]">Today</span>
      </div>
      <p class="text-3xl font-serif-display font-bold text-[#1C1C1B]">{{ $todayAppointments }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Clinic-wide scheduled visits</p>
    </div>
  </div>

  <!-- DOCTORS TABLE -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-4 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-sm font-bold text-[#1C1C1B]">Attending Physicians</h3>
        <p class="text-[11px] text-[#6E716A]">Appointment and patient volume per doctor</p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $totalDoctors }} Doctors
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="p-3.5">Doctor</th>
            <th class="p-3.5">Department</th>
            <th class="p-3.5">Specialization</th>
            <th class="p-3.5">Appointments</th>
            <th class="p-3.5">Patients</th>
            <th class="p-3.5">Consultation Fee</th>
            <th class="p-3.5 text-right">Queue</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E6E4DD]">
          @forelse($doctors as $doctor)
            <tr class="hover:bg-[#F9F8F4] transition">
              <td class="p-3.5">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-full bg-[#14241E] text-white flex items-center justify-center font-bold text-[10px]">
                    {{ strtoupper(mb_substr($doctor->user?->first_name ?? 'D', 0, 1) . mb_substr($doctor->user?->last_name ?? '', 0, 1)) }}
                  </div>
                  <div>
                    <p class="font-bold text-[#1C1C1B]">Dr. {{ $doctor->user?->full_name ?? 'Doctor' }}</p>
                    <p class="text-[11px] text-[#6E716A]">{{ $doctor->user?->email }}</p>
                  </div>
                </div>
              </td>
              <td class="p-3.5">
                <span class="font-medium text-[#1C1C1B]">{{ $doctor->department?->name ?? 'General Medicine' }}</span>
              </td>
              <td class="p-3.5">
                <span class="text-[#6E716A]">{{ $doctor->specialization }}</span>
              </td>
              <td class="p-3.5">
                <p class="font-bold text-[#1C1C1B]">{{ $doctor->appointments_count }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $completedCounts[$doctor->id] ?? 0 }} completed</p>
              </td>
              <td class="p-3.5">
                <span class="font-bold text-[#1C1C1B]">{{ $patientCounts[$doctor->id] ?? 0 }}</span>
              </td>
              <td class="p-3.5">
                <span class="font-semibold text-[#1C1C1B]">{{ number_format((float) $doctor->consultation_fee, 2) }}</span>
              </td>
              <td class="p-3.5 text-right">
                <a
                  href="{{ route('appointments.index', ['doctor_id' => $doctor->id]) }}"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#14241E] text-white hover:bg-[#1E352C] transition"
                >
                  Open
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="p-6 text-center text-[#6E716A]">
                No doctors are registered yet.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
