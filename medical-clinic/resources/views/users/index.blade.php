@extends('layouts.app')

@section('title', 'Users & Web Entry Log | QMS Clinical')
@section('header_title', 'Users & Entries')

@section('content')
  <!-- TOP METRIC CARDS -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Total Accounts</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Registered</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $stats['total'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Users across the clinic portal</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Clinical Staff</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Staff</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $stats['staff'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Doctors, nurses, receptionists</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Patients</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#F3F1EA] text-[#1C1C1B] shrink-0">Registry</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $stats['patients'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Registered clinic patients</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Online Now</span>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#2E6F56] border border-[#D4DDD0] shrink-0">
          <span class="w-1.5 h-1.5 rounded-full bg-[#2E6F56] animate-pulse"></span>
          Live
        </span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#2E6F56]">{{ $stats['active_now'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Active in last 15 minutes</p>
    </div>
  </div>

  <!-- MAIN ENTRY LOG CONTAINER -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden shadow-2xs">
    <!-- Header with Search & Date Controls -->
    <div class="p-6 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
      <div>
        <h2 class="text-lg font-bold text-[#14241E]">Traffic &amp; Web Entry Log</h2>
        <p class="text-xs text-[#5C615B] mt-0.5">Real-time log of users who registered or entered the web system</p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 text-sm">
        <!-- Date & Search Form -->
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2.5">
          @if(($filters['role'] ?? 'all') !== 'all')
            <input type="hidden" name="role" value="{{ $filters['role'] }}">
          @endif

          <input
            type="date"
            name="from"
            value="{{ $filters['from'] }}"
            aria-label="From date"
            class="px-3.5 py-2 rounded-lg bg-[#F9F8F4] border border-[#DCD9CE] text-[#1C1C1B] font-medium outline-none focus:border-[#14241E] transition"
          >
          <span class="text-[#6E716A] font-semibold">→</span>
          <input
            type="date"
            name="to"
            value="{{ $filters['to'] }}"
            aria-label="To date"
            class="px-3.5 py-2 rounded-lg bg-[#F9F8F4] border border-[#DCD9CE] text-[#1C1C1B] font-medium outline-none focus:border-[#14241E] transition"
          >

          <input
            type="text"
            name="search"
            value="{{ $filters['search'] }}"
            placeholder="Search name, email, MRN..."
            class="w-60 px-3.5 py-2 rounded-lg bg-[#F9F8F4] border border-[#DCD9CE] text-[#1C1C1B] font-medium outline-none focus:border-[#14241E] transition"
          >
          <button
            type="submit"
            class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition cursor-pointer"
          >
            Search
          </button>

          @if($filters['search'] || $filters['from'] || $filters['to'] || ($filters['role'] !== 'all' && $filters['role'] !== ''))
            <a
              href="{{ route('users.index') }}"
              class="px-4 py-2 rounded-lg bg-white border border-[#DCD9CE] text-[#5C615B] hover:text-[#1C1C1B] hover:bg-[#F9F8F4] font-semibold transition"
            >
              Reset
            </a>
          @endif
        </form>

        <!-- CSV Export -->
        <a
          href="{{ route('dashboard.export', request()->query()) }}"
          class="px-4 py-2 rounded-lg border border-[#DCD9CE] bg-white font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition flex items-center gap-1.5"
        >
          <span>📄</span>
          <span>Export CSV</span>
        </a>
      </div>
    </div>

    <!-- Role Filter Tabs -->
    <div class="px-6 py-3.5 bg-[#F9F8F4] border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3 text-xs font-semibold">
      <div class="flex flex-wrap items-center gap-2">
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
          class="px-3.5 py-2 rounded-lg transition {{ $activeRole === 'all' || $activeRole === '' ? 'bg-[#14241E] text-white shadow-2xs' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
        >
          All Entries
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'staff'])) }}"
          class="px-3.5 py-2 rounded-lg transition {{ $activeRole === 'staff' ? 'bg-[#14241E] text-white shadow-2xs' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
        >
          Clinical Staff
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'patient'])) }}"
          class="px-3.5 py-2 rounded-lg transition {{ $activeRole === 'patient' ? 'bg-[#14241E] text-white shadow-2xs' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
        >
          Patients
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'doctor'])) }}"
          class="px-3.5 py-2 rounded-lg transition {{ $activeRole === 'doctor' ? 'bg-[#14241E] text-white shadow-2xs' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
        >
          Doctors
        </a>
        <a
          href="{{ route('users.index', array_merge($baseParams, ['role' => 'nurse'])) }}"
          class="px-3.5 py-2 rounded-lg transition {{ $activeRole === 'nurse' ? 'bg-[#14241E] text-white shadow-2xs' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
        >
          Nurses
        </a>
      </div>

      <span class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#EEF2EC] text-[#14241E]">
        {{ $users->total() }} Total Matching
      </span>
    </div>

    <!-- Table of Users -->
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-[#F9F8F4] text-xs font-bold uppercase tracking-wider text-[#5C615B] border-b border-[#E6E4DD]">
          <tr>
            <th class="p-4">User &amp; Email</th>
            <th class="p-4">Role &amp; Details</th>
            <th class="p-4">Entry Time</th>
            <th class="p-4">Source / IP</th>
            <th class="p-4">Status</th>
            <th class="p-4 text-center">Avatar</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#F0EFEA]">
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
                'patient' => 'bg-[#F3F1EA] text-[#3A3E3A] border-[#DCD9CE]',
                default => 'bg-[#F9F8F4] text-[#1C1C1B] border-[#E6E4DD]',
              };
            @endphp
            <tr class="hover:bg-[#F9F8F4] transition">
              <!-- Name & Email -->
              <td class="p-4">
                <div class="flex items-center gap-2.5">
                  @if($isOnline)
                    <span class="w-2 h-2 rounded-full bg-[#2E6F56] animate-pulse shrink-0" title="Online now"></span>
                  @endif
                  <div>
                    <p class="font-bold text-[#1C1C1B]">{{ $displayName }}</p>
                    <p class="text-xs text-[#5C615B]">{{ $user->email }}</p>
                    @if(!empty($user->phone))
                      <p class="text-xs text-[#6E716A] mt-0.5">{{ $user->phone }}</p>
                    @endif
                  </div>
                </div>
              </td>

              <!-- Role & Details -->
              <td class="p-4">
                <div class="space-y-1">
                  <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize {{ $roleBadgeBg }}">
                    {{ str_replace('_', ' ', $user->role ?? 'user') }}
                  </span>
                  @if($user->patient && $user->patient->mrn)
                    <p class="text-xs font-mono text-[#5C615B]">MRN: {{ $user->patient->mrn }}</p>
                  @elseif($user->doctor)
                    <p class="text-xs text-[#5C615B]">
                      {{ $user->doctor->specialization ?? 'Practitioner' }}
                      @if($user->doctor->department)
                        · {{ $user->doctor->department->name }}
                      @endif
                    </p>
                  @endif
                </div>
              </td>

              <!-- Entry Time -->
              <td class="p-4 whitespace-nowrap">
                <p class="font-semibold text-[#1C1C1B]">Entered {{ $enteredAt }}</p>
                <p class="text-xs text-[#5C615B] mt-0.5">
                  {{ $user->created_at ? $user->created_at->format('M d, Y H:i') : '—' }}
                </p>
              </td>

              <!-- Source / IP -->
              <td class="p-4">
                <span class="inline-block px-2.5 py-1 rounded-md bg-[#EEF2EC] text-[#14241E] font-semibold text-xs">
                  {{ $session->ip_address ?? 'Web Portal' }}
                </span>
                @if($session && !empty($session->user_agent))
                  <p class="text-xs text-[#5C615B] truncate max-w-xs mt-1" title="{{ $session->user_agent }}">
                    {{ Str::limit($session->user_agent, 32) }}
                  </p>
                @endif
              </td>

              <!-- Online / Offline Status -->
              <td class="p-4 whitespace-nowrap">
                @if($isOnline)
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#2E6F56]"></span>
                    Active
                  </span>
                @else
                  <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold text-[#5C615B] bg-[#F3F1EA]">
                    Offline
                  </span>
                @endif
              </td>

              <!-- Initials Avatar -->
              <td class="p-4 text-center">
                <div class="w-9 h-9 rounded-full bg-[#14241E] text-white flex items-center justify-center font-bold text-xs mx-auto shadow-2xs">
                  {{ $initials }}
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-10 text-center text-[#5C615B]">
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
      <div class="px-6 py-4 border-t border-[#E6E4DD] bg-[#F9F8F4] flex flex-wrap items-center justify-between gap-4 text-sm">
        <p class="text-[#5C615B]">
          Showing <span class="font-bold text-[#14241E]">{{ $users->firstItem() }}</span> to
          <span class="font-bold text-[#14241E]">{{ $users->lastItem() }}</span> of
          <span class="font-bold text-[#14241E]">{{ $users->total() }}</span> users
        </p>

        <div class="flex items-center gap-2">
          {{-- Previous Page Link --}}
          @if($users->onFirstPage())
            <span class="px-3.5 py-2 rounded-lg border border-[#E6E4DD] text-[#A3A89E] bg-white cursor-not-allowed">
              ← Previous
            </span>
          @else
            <a
              href="{{ $users->previousPageUrl() }}"
              class="px-3.5 py-2 rounded-lg border border-[#DCD9CE] bg-white text-[#1C1C1B] font-semibold hover:bg-[#F3F1EA] transition"
            >
              ← Previous
            </a>
          @endif

          {{-- Next Page Link --}}
          @if($users->hasMorePages())
            <a
              href="{{ $users->nextPageUrl() }}"
              class="px-3.5 py-2 rounded-lg border border-[#DCD9CE] bg-white text-[#1C1C1B] font-semibold hover:bg-[#F3F1EA] transition"
            >
              Next →
            </a>
          @else
            <span class="px-3.5 py-2 rounded-lg border border-[#E6E4DD] text-[#A3A89E] bg-white cursor-not-allowed">
              Next →
            </span>
          @endif
        </div>
      </div>
    @endif
  </div>
@endsection
