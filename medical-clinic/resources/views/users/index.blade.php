@extends('layouts.app')

@section('title', 'Users & Web Entry Log | QMS Clinical')

@section('header_title', 'Users & Entries')

@section('content')
  <!-- TOP METRIC CARDS -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-[#6E716A]">Total Accounts</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Registered</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $stats['total'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Users across the clinic portal</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-[#6E716A]">Clinical Staff</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Staff</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $stats['staff'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Doctors, nurses, receptionists</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-[#6E716A]">Patients</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#F3F1EA] text-[#1C1C1B]">Registry</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $stats['patients'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Registered clinic patients</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-semibold text-[#6E716A]">Online Now</span>
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
          Live
        </span>
      </div>
      <p class="text-3xl font-bold text-emerald-700">{{ $stats['active_now'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Active in last 15 minutes</p>
    </div>
  </div>

  <!-- MAIN ENTRY LOG CONTAINER -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <!-- Header with Search & Date Controls -->
    <div class="p-5 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
      <div>
        <h2 class="text-base font-bold text-[#1C1C1B]">Traffic &amp; Web Entry Log</h2>
        <p class="text-xs text-[#6E716A] mt-0.5">Real-time log of users who registered or entered the web system</p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <!-- Date & Search Form -->
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
          @if(($filters['role'] ?? 'all') !== 'all')
            <input type="hidden" name="role" value="{{ $filters['role'] }}">
          @endif

          <input
            type="date"
            name="from"
            value="{{ $filters['from'] }}"
            aria-label="From date"
            class="px-2.5 py-1.5 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
          >
          <span class="text-[#6E716A]">→</span>
          <input
            type="date"
            name="to"
            value="{{ $filters['to'] }}"
            aria-label="To date"
            class="px-2.5 py-1.5 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
          >

          <input
            type="text"
            name="search"
            value="{{ $filters['search'] }}"
            placeholder="Search name, email, MRN..."
            class="px-3 py-1.5 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E] w-56"
          >
          <button
            type="submit"
            class="px-3.5 py-1.5 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
          >
            Search
          </button>

          @if($filters['search'] || $filters['from'] || $filters['to'] || ($filters['role'] !== 'all' && $filters['role'] !== ''))
            <a
              href="{{ route('users.index') }}"
              class="px-3 py-1.5 rounded-lg bg-white border border-[#E6E4DD] text-[#6E716A] hover:text-[#1C1C1B] font-semibold transition"
            >
              Reset
            </a>
          @endif
        </form>

        <!-- CSV Export -->
        <a
          href="{{ route('dashboard.export', request()->query()) }}"
          class="px-3.5 py-1.5 rounded-lg border border-[#E6E4DD] bg-white text-xs font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition flex items-center gap-1.5"
        >
          <span>📄</span>
          <span>Export CSV</span>
        </a>
      </div>
    </div>

    <!-- Role Filter Tabs -->
    <div class="px-5 py-3 bg-[#F9F8F4] border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3 text-xs">
      <div class="flex flex-wrap items-center gap-1.5">
        @php
          $baseParams = array_filter([
            'search' => $filters['search'] ?: null,
            'from' => $filters['from'] ?: null,
            'to' => $filters['to'] ?: null,
          ]);
          $activeRole = $filters['role'] ?? 'all';
        @endphp

        <a
          href="{{ route('users.index', $baseParams) }}"
          class="px-3.5 py-1.5 rounded-md font-semibold transition {{ $activeRole === 'all' || $activeRole === '' ? 'bg-[#14241E] text-white shadow-sm' : 'text-[#6E716A] hover:bg-white hover:text-[#1C1C1B]' }}"
        >
          All Entries
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'staff'])) }}"
          class="px-3.5 py-1.5 rounded-md font-semibold transition {{ $activeRole === 'staff' ? 'bg-[#14241E] text-white shadow-sm' : 'text-[#6E716A] hover:bg-white hover:text-[#1C1C1B]' }}"
        >
          Clinical Staff
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'patient'])) }}"
          class="px-3.5 py-1.5 rounded-md font-semibold transition {{ $activeRole === 'patient' ? 'bg-[#14241E] text-white shadow-sm' : 'text-[#6E716A] hover:bg-white hover:text-[#1C1C1B]' }}"
        >
          Patients
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'doctor'])) }}"
          class="px-3.5 py-1.5 rounded-md font-semibold transition {{ $activeRole === 'doctor' ? 'bg-[#14241E] text-white shadow-sm' : 'text-[#6E716A] hover:bg-white hover:text-[#1C1C1B]' }}"
        >
          Doctors
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'nurse'])) }}"
          class="px-3.5 py-1.5 rounded-md font-semibold transition {{ $activeRole === 'nurse' ? 'bg-[#14241E] text-white shadow-sm' : 'text-[#6E716A] hover:bg-white hover:text-[#1C1C1B]' }}"
        >
          Nurses
        </a>
      </div>

      <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $users->total() }} Total Matching
      </span>
    </div>

    <!-- Table of Users -->
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="p-4">User &amp; Email</th>
            <th class="p-4">Role &amp; Details</th>
            <th class="p-4">Entry Time</th>
            <th class="p-4">Source / IP</th>
            <th class="p-4">Status</th>
            <th class="p-4 text-center">Avatar</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E6E4DD]">
          @forelse($users as $user)
            @php
              $session = $latestSessions[$user->id] ?? null;
              $isOnline = in_array($user->id, $activeNowUserIds, true);
              $enteredAt = ($session && !empty($session->last_activity))
                  ? \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans()
                  : ($user->created_at?->diffForHumans() ?? 'Recently');
              $displayName = $user->full_name ?: trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
              $initials = strtoupper(
                  mb_substr($user->first_name ?? $displayName, 0, 1) .
                  mb_substr($user->last_name ?? '', 0, 1)
              ) ?: 'U';

              $roleBadgeBg = match($user->role) {
                'doctor' => 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]',
                'nurse' => 'bg-sky-50 text-sky-800 border-sky-200',
                'admin' => 'bg-purple-50 text-purple-800 border-purple-200',
                'receptionist' => 'bg-amber-50 text-amber-800 border-amber-200',
                'patient' => 'bg-[#F3F1EA] text-[#475569] border-[#E2DFD5]',
                default => 'bg-[#F9F8F4] text-[#1C1C1B] border-[#E6E4DD]',
              };
            @endphp
            <tr class="hover:bg-[#F9F8F4] transition">
              <!-- Name & Email -->
              <td class="p-4">
                <div class="flex items-center gap-2">
                  @if($isOnline)
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0" title="Online now"></span>
                  @endif
                  <div>
                    <p class="font-bold text-[#1C1C1B] text-sm">{{ $displayName }}</p>
                    <p class="text-[11px] text-[#6E716A]">{{ $user->email }}</p>
                    @if(!empty($user->phone))
                      <p class="text-[10px] text-[#8C9086] mt-0.5">{{ $user->phone }}</p>
                    @endif
                  </div>
                </div>
              </td>

              <!-- Role & Details -->
              <td class="p-4">
                <div class="space-y-1">
                  <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-semibold border capitalize {{ $roleBadgeBg }}">
                    {{ str_replace('_', ' ', $user->role ?? 'user') }}
                  </span>
                  @if($user->patient && $user->patient->mrn)
                    <p class="text-[10px] font-mono text-[#6E716A]">MRN: {{ $user->patient->mrn }}</p>
                  @elseif($user->doctor)
                    <p class="text-[10px] text-[#6E716A]">
                      {{ $user->doctor->specialization ?? 'Practitioner' }}
                      @if($user->doctor->department)
                        · {{ $user->doctor->department->name }}
                      @endif
                    </p>
                  @endif
                </div>
              </td>

              <!-- Entry Time -->
              <td class="p-4">
                <p class="font-medium text-[#1C1C1B]">Entered {{ $enteredAt }}</p>
                <p class="text-[10px] text-[#8C9086]">
                  {{ $user->created_at ? $user->created_at->format('M d, Y H:i') : '—' }}
                </p>
              </td>

              <!-- Source / IP -->
              <td class="p-4">
                <span class="inline-block px-2.5 py-1 rounded bg-[#EEF2EC] text-[#14241E] font-semibold text-[11px]">
                  {{ $session->ip_address ?? 'Web Portal' }}
                </span>
                @if($session && !empty($session->user_agent))
                  <p class="text-[10px] text-[#8C9086] truncate max-w-xs mt-1" title="{{ $session->user_agent }}">
                    {{ Str::limit($session->user_agent, 28) }}
                  </p>
                @endif
              </td>

              <!-- Online / Offline Status -->
              <td class="p-4">
                @if($isOnline)
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                    Active
                  </span>
                @else
                  <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium text-[#6E716A] bg-[#F3F1EA]">
                    Offline
                  </span>
                @endif
              </td>

              <!-- Initials Avatar -->
              <td class="p-4 text-center">
                <div class="w-8 h-8 rounded-full bg-[#14241E] text-white flex items-center justify-center font-bold text-[11px] mx-auto shadow-sm">
                  {{ $initials }}
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-10 text-center text-[#6E716A]">
                <p class="text-sm font-semibold text-[#1C1C1B]">No users found</p>
                <p class="text-xs mt-1">Try adjusting your role filter or search criteria.</p>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Pagination Controls -->
    @if($users->hasPages())
      <div class="p-4 border-t border-[#E6E4DD] bg-[#F9F8F4] flex flex-wrap items-center justify-between gap-4 text-xs">
        <p class="text-[#6E716A]">
          Showing <span class="font-bold text-[#1C1C1B]">{{ $users->firstItem() }}</span> to
          <span class="font-bold text-[#1C1C1B]">{{ $users->lastItem() }}</span> of
          <span class="font-bold text-[#1C1C1B]">{{ $users->total() }}</span> users
        </p>

        <div class="flex items-center gap-1.5">
          {{-- Previous Page Link --}}
          @if($users->onFirstPage())
            <span class="px-3 py-1.5 rounded-lg border border-[#E6E4DD] text-[#A3A89E] bg-white cursor-not-allowed">
              ← Previous
            </span>
          @else
            <a
              href="{{ $users->previousPageUrl() }}"
              class="px-3 py-1.5 rounded-lg border border-[#E6E4DD] bg-white text-[#1C1C1B] font-semibold hover:bg-[#F3F1EA] transition"
            >
              ← Previous
            </a>
          @endif

          {{-- Next Page Link --}}
          @if($users->hasMorePages())
            <a
              href="{{ $users->nextPageUrl() }}"
              class="px-3 py-1.5 rounded-lg border border-[#E6E4DD] bg-white text-[#1C1C1B] font-semibold hover:bg-[#F3F1EA] transition"
            >
              Next →
            </a>
          @else
            <span class="px-3 py-1.5 rounded-lg border border-[#E6E4DD] text-[#A3A89E] bg-white cursor-not-allowed">
              Next →
            </span>
          @endif
        </div>
      </div>
    @endif
  </div>
@endsection
