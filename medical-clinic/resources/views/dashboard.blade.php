<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QMS — Clinical Operations Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      background-color: #F9F8F4;
      color: #1C1C1B;
    }
  </style>
</head>
<body class="h-screen overflow-hidden flex antialiased">

  <!-- LEFT PERSISTENT SIDEBAR (Deep Forest #14241E + QMS Navigation) -->
  <aside class="w-64 bg-[#14241E] text-[#E6E4DD] flex flex-col justify-between p-4 h-screen shrink-0">
    <div class="space-y-4 min-h-0">
      <!-- Brand Header -->
      <div class="flex items-center gap-3 px-2 pb-3 border-b border-white/10">
        <div class="w-9 h-9 rounded-lg bg-[#E6E4DD] text-[#14241E] flex items-center justify-center font-bold text-xl">
          Q
        </div>
        <div>
          <h1 class="text-sm font-bold tracking-wide text-white uppercase">QMS Clinical</h1>
          <p class="text-[11px] text-[#A3A89E]">Operations &amp; Registry</p>
        </div>
      </div>

      <!-- Navigation Links -->
      <nav class="space-y-0.5 text-xs font-medium">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg bg-white/15 text-white font-semibold">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
          </svg>
          <span>Dashboard</span>
        </a>
        @if(auth()->user()?->canAccessDoctorsSection())
          <a href="{{ Route::has('doctors.index') ? route('doctors.index') : '#doctors' }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg text-[#C4C7BE] hover:bg-white/10 hover:text-white transition">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3" />
              <path d="M8 15v1a6 6 0 0 0 6 6a6 6 0 0 0 6-6v-4" />
              <circle cx="20" cy="10" r="2" />
            </svg>
            <span>Doctors</span>
          </a>
        @endif
        <a href="{{ Route::has('services.index') ? route('services.index') : route('dashboard') . '#services' }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('services.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="8" y="2" width="8" height="4" rx="1" />
            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
            <path d="M12 11h4" />
            <path d="M12 16h4" />
            <path d="M8 11h.01" />
            <path d="M8 16h.01" />
          </svg>
          <span>Services</span>
        </a>
        <a href="{{ Route::has('appointments.index') ? route('appointments.index') : '#appointments' }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg text-[#C4C7BE] hover:bg-white/10 hover:text-white transition">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4" />
            <path d="M8 2v4" />
            <path d="M3 10h18" />
          </svg>
          <span>Appointments</span>
        </a>
        <a href="{{ Route::has('operations.index') ? route('operations.index') : '#operations' }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg text-[#C4C7BE] hover:bg-white/10 hover:text-white transition">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <polyline points="12 6 12 12 16 14" />
          </svg>
          <span>Operation Schedule</span>
        </a>
        <a href="{{ Route::has('analytics.index') ? route('analytics.index') : route('dashboard') . '#analytics' }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('analytics.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 3v18h18" />
            <path d="M8 17V9" />
            <path d="M13 17V5" />
            <path d="M18 17v-3" />
          </svg>
          <span>Analytics</span>
        </a>
        <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg text-[#C4C7BE] hover:bg-white/10 hover:text-white transition">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          <span>Users &amp; Entries</span>
        </a>
        <a href="{{ Route::has('audit-logs.index') ? route('audit-logs.index') : route('dashboard') . '#audit-logs' }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('audit-logs.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
            <path d="m9 12 2 2 4-4" />
          </svg>
          <span>Audit Logs</span>
        </a>
      </nav>
    </div>

    <!-- Signed-In User Footer -->
    <div class="pt-3 border-t border-white/10 space-y-2.5">
      <div class="px-2">
        <p class="text-[10px] uppercase tracking-wider text-[#A3A89E]">Signed in as</p>
        <p class="text-xs font-bold text-white mt-0.5">{{ auth()->user()->full_name ?? auth()->user()->name ?? 'Aslan Rahmatulloev' }}</p>
        <p class="text-[11px] text-[#A3A89E] capitalize">{{ auth()->user()->role ?? 'admin' }}</p>
      </div>
      @if(Route::has('logout'))
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="flex items-center justify-center gap-2 w-full py-2 rounded-lg border border-white/15 text-xs text-[#E6E4DD] hover:bg-white/10 transition">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
              <polyline points="16 17 21 12 16 7" />
              <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
            <span>Sign Out</span>
          </button>
        </form>
      @else
        <a href="#" class="flex items-center justify-center gap-2 w-full py-2 rounded-lg border border-white/15 text-xs text-[#E6E4DD] hover:bg-white/10 transition">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" y1="12" x2="9" y2="12" />
          </svg>
          <span>Sign Out</span>
        </a>
      @endif
    </div>
  </aside>

  <!-- MAIN CONTENT SHELL -->
  <div class="flex-1 flex flex-col min-w-0">


    <!-- SCHEDULED MAINTENANCE COUNTDOWN BANNER -->
    @include('partials.maintenance-banner')

    <!-- TOP BAR -->
    @php
        $dashUser = auth()->user();
        $isDashAdmin = $dashUser && (
            strtolower(trim((string) ($dashUser->role ?? ''))) === 'admin'
            || (method_exists($dashUser, 'isAdmin') && $dashUser->isAdmin())
        );
    @endphp

    <header class="h-14 bg-white border-b border-[#E6E4DD] px-8 flex items-center justify-between shrink-0">
      <span class="text-xs font-semibold text-[#1C1C1B]">Dashboard</span>
      @if($isDashAdmin)
        <button
          type="button"
          onclick="document.getElementById('qms-maintenance-modal').classList.remove('hidden')"
          class="px-3 py-1.5 rounded-lg bg-[#FEF3C7] border border-[#F59E0B]/40 text-[#78350F] text-xs font-semibold hover:bg-[#FDE68A] transition"
        >
          Schedule Maintenance
        </button>
      @endif
    </header>

    <!-- SCROLLABLE DASHBOARD BODY -->
    <main class="flex-1 p-8 space-y-6 overflow-y-auto">

      @php
        $entryCount = $totalEntriesCount ?? (isset($entries) ? $entries->count() : 0);
        $patientCount = $totalPatients ?? 0;
        $appointmentCount = $activeAppointments ?? 0;
        $completedCount = $completedAppointments ?? 0;
        $cancelledCount = $cancelledAppointments ?? 0;
        $pendingCount = $pendingAppointments ?? 0;
        $bedCount = $activeBeds ?? 0;
        $fromVal = $filters['from'] ?? request('from', '');
        $toVal = $filters['to'] ?? request('to', '');
        $searchVal = $filters['search'] ?? request('search', '');
        $roleVal = $filters['role'] ?? request('role', 'all');
        $isFiltered = $filters['active'] ?? ($fromVal !== '' || $toVal !== '' || $searchVal !== '' || $roleVal !== 'all');

        $trafficMap = $trafficVolume ?? [
          '9:00' => 0, '10:00' => 0, '11:00' => 0, '12:00' => 0,
          '13:00' => 0, '14:00' => 0, '15:00' => 0, '16:00' => 0,
          '17:00' => 0, '18:00' => 0, '19:00' => 0, 'Other' => 0,
        ];
        $maxTraffic = max(1, max($trafficMap));

        $statusBars = $patientStatusBreakdown ?? [
          'Complete' => $completedCount,
          'Waiting' => $pendingCount,
          'In Room' => 0,
          'No-show' => 0,
          'Cancelled' => $cancelledCount,
        ];
        $totalStatusCount = max(1, array_sum($statusBars));

        $scheduledSourceCount = $sourceBreakdown['appointments'] ?? $appointmentCount;
        $walkInSourceCount = $sourceBreakdown['walk_ins'] ?? 0;
      @endphp

      <!-- LIVE BROADCAST NOTICE BANNER -->
      @if(!empty($activeBroadcast))
        <div id="liveAlertBanner" class="bg-[#14241E] text-white px-5 py-3.5 rounded-xl flex items-center justify-between gap-4">
          <div class="flex items-center gap-3 text-xs">
            <span class="px-2 py-0.5 rounded bg-white/15 font-bold uppercase tracking-wider text-[10px]">Broadcast</span>
            <div>
              <p class="font-medium">{{ $activeBroadcast['message'] }}</p>
              <p class="text-[10px] text-[#A3A89E] mt-0.5">
                Sent by {{ $activeBroadcast['sender'] ?? 'Station' }} at {{ $activeBroadcast['sent_at'] ?? '' }}
                @if(!empty($activeBroadcast['expires_at']))
                  · Auto-clears at {{ $activeBroadcast['expires_at'] }}
                @endif
              </p>
            </div>
          </div>
          <form method="POST" action="{{ route('dashboard.broadcast.dismiss') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-xs text-[#C4C7BE] hover:text-white font-semibold">
              Dismiss ✕
            </button>
          </form>
        </div>
      @endif

      <!-- OVERVIEW HEADER + DATE RANGE FILTER -->
      <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
        <div>
          <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Clinical Precision &amp; Operations</p>
          <h2 class="text-3xl font-bold text-[#1C1C1B]">Dashboard Overview</h2>
          <p class="text-xs text-[#6E716A] mt-0.5">
            @if($fromVal !== '' || $toVal !== '')
              Filtered window:
              <strong class="text-[#1C1C1B]">{{ $fromVal ?: 'Beginning' }}</strong>
              <span>→</span>
              <strong class="text-[#1C1C1B]">{{ $toVal ?: 'Today' }}</strong>
            @else
              Real-time clinic performance metrics and operational activity (All dates)
            @endif
          </p>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2 text-xs">
          @if($searchVal !== '')
            <input type="hidden" name="search" value="{{ $searchVal }}">
          @endif
          @if($roleVal !== 'all')
            <input type="hidden" name="role" value="{{ $roleVal }}">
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

      <!-- SYSTEM / QUEUE ACTION BANNER -->
      <div class="bg-[#F3F1EA] p-4 rounded-xl border border-[#E2DFD5] flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div>
            <p class="text-xs font-bold text-[#1C1C1B]">
              @if($isFiltered)
                Active Filters Applied
              @else
                Operational &amp; Queue Controls
              @endif
            </p>
            <p class="text-[11px] text-[#6E716A]">
              @if($isFiltered)
                Showing metrics and clinic traffic matching your active filter criteria.
              @else
                Review live appointments, bed assignments, and traffic activity across the clinic.
              @endif
            </p>
          </div>
        </div>
        <div class="flex items-center gap-2 text-xs">
          <a
            href="{{ route('dashboard') }}"
            class="px-3.5 py-2 rounded-lg bg-white border border-[#E6E4DD] font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
          >
            Reset Filter
          </a>
          <a
            href="{{ route('dashboard.export', request()->only(['from', 'to', 'search', 'role'])) }}"
            class="px-3.5 py-2 rounded-lg bg-white border border-[#E6E4DD] font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
          >
            Export CSV
          </a>
          <button
            type="button"
            onclick="openBroadcastModal()"
            class="px-3.5 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
          >
            Broadcast Alert
          </button>
        </div>
      </div>

      <!-- PRIMARY KPI METRIC CARDS (4 COLUMNS) -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Users & Entries -->
        <a href="{{ route('users.index') }}" class="block bg-white p-5 rounded-xl border border-[#E6E4DD] hover:border-[#14241E] transition group">
          <div class="flex items-center justify-between mb-3">
            <span class="text-[11px] font-semibold text-[#6E716A] group-hover:text-[#14241E]">Registered Users</span>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Open Tab →</span>
          </div>
          <p class="text-3xl font-bold text-[#1C1C1B]">{{ $entryCount }}</p>
          <p class="text-[11px] text-[#6E716A] mt-1">View users &amp; access entries tab</p>
        </a>

        <!-- Card 2: Total Patients -->
        <a href="{{ Route::has('users.index') ? route('users.index', ['role' => 'patient']) : '#traffic-overview' }}" class="block bg-white p-5 rounded-xl border border-[#E6E4DD] hover:border-[#14241E] transition group">
          <div class="flex items-center justify-between mb-3">
            <span class="text-[11px] font-semibold text-[#6E716A] group-hover:text-[#14241E]">Total Patients</span>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Registry →</span>
          </div>
          <p class="text-3xl font-bold text-[#1C1C1B]">{{ $patientCount }}</p>
          <p class="text-[11px] text-[#6E716A] mt-1">Registered patient records</p>
        </a>

        <!-- Card 3: Active Appointments -->
        <a href="{{ Route::has('appointments.index') ? route('appointments.index') : '#traffic-overview' }}" class="block bg-white p-5 rounded-xl border border-[#E6E4DD] hover:border-[#14241E] transition group">
          <div class="flex items-center justify-between mb-3">
            <span class="text-[11px] font-semibold text-[#6E716A] group-hover:text-[#14241E]">Active Appointments</span>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Queue →</span>
          </div>
          <p class="text-3xl font-bold text-[#1C1C1B]">{{ $appointmentCount }}</p>
          <p class="text-[11px] text-[#6E716A] mt-1">Scheduled clinic appointments</p>
        </a>

        <!-- Card 4: Active Bed Assignments -->
        <a href="{{ Route::has('operations.index') ? route('operations.index') : '#traffic-overview' }}" class="block bg-white p-5 rounded-xl border border-[#E6E4DD] hover:border-[#14241E] transition group">
          <div class="flex items-center justify-between mb-3">
            <span class="text-[11px] font-semibold text-[#6E716A] group-hover:text-[#14241E]">Active Bed Assignments</span>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Inpatient →</span>
          </div>
          <p class="text-3xl font-bold text-[#1C1C1B]">{{ $bedCount }}</p>
          <p class="text-[11px] text-[#6E716A] mt-1">Currently occupied beds</p>
        </a>
      </div>

      <!-- OPERATIONAL APPOINTMENT STATUS ROW (3 COLUMNS) -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-[#E6E4DD]">
          <p class="text-[11px] font-semibold text-[#6E716A]">Completed Visits</p>
          <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $completedCount }}</p>
        </div>

        <div class="bg-white p-4 rounded-xl border border-[#E6E4DD]">
          <p class="text-[11px] font-semibold text-[#6E716A]">Pending / Scheduled</p>
          <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $pendingCount }}</p>
        </div>

        <div class="bg-white p-4 rounded-xl border border-[#E6E4DD]">
          <p class="text-[11px] font-semibold text-[#6E716A]">Cancelled Visits</p>
          <p class="text-2xl font-bold text-[#1C1C1B] mt-0.5">{{ $cancelledCount }}</p>
        </div>
      </div>

      <!-- BOTTOM WORKFLOW SPLIT: TRAFFIC VOLUME + RECENT APPOINTMENTS (2/3) + PATIENT STATUS, SOURCE & CLINIC SUMMARY (1/3) -->
      <div id="traffic-overview" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- Left 2 Columns: Traffic Volume + Recent Appointments -->
        <div class="lg:col-span-2 space-y-6">

          <!-- Traffic Volume -->
          <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-col justify-between min-h-[420px]">
            <div class="flex items-center justify-between gap-3 flex-wrap">
              <div>
                <h3 class="text-base font-bold text-[#1C1C1B]">Traffic Volume</h3>
                <p class="text-[11px] text-[#6E716A] mt-0.5">Hourly clinic appointment &amp; visit flow</p>
              </div>
              <div class="flex items-center gap-2 flex-wrap text-[11px] font-semibold">
                <span class="px-2.5 py-1 rounded-full bg-[#F3F1EA] text-[#1C1C1B]">
                  Peak: {{ $trafficInsights['peak_hour'] ?? 'None' }} ({{ $trafficInsights['peak_count'] ?? 0 }})
                </span>
                <span class="px-2.5 py-1 rounded-full bg-[#F3F1EA] text-[#1C1C1B]">
                  Avg: {{ $trafficInsights['avg_per_slot'] ?? 0 }}/slot
                </span>
                <span class="px-2.5 py-1 rounded-full bg-[#EEF2EC] text-[#14241E]">
                  {{ array_sum($trafficMap) }} Visits
                </span>
              </div>
            </div>

            <div class="mt-8 pt-6 flex-1 flex flex-col justify-end">
              <div class="grid grid-cols-12 gap-2 items-end h-64 px-1">
                @foreach($trafficMap as $hourLabel => $count)
                  @php
                    $heightPercent = $count > 0 ? max(12, round(($count / $maxTraffic) * 100)) : 4;
                  @endphp
                  <div class="flex flex-col items-center justify-end h-full group">
                    <span class="text-[11px] font-bold text-[#1C1C1B] mb-1.5 {{ $count === 0 ? 'opacity-40' : '' }}">
                      {{ $count }}
                    </span>
                    <div class="w-full max-w-[38px] flex items-end justify-center h-48">
                      <div
                        data-bar-height="{{ $heightPercent }}"
                        title="{{ $hourLabel }} — {{ $count }} visits"
                        class="w-full rounded-t-md transition-all duration-300 {{ $count > 0 ? 'bg-[#D9534F] group-hover:bg-[#14241E]' : 'bg-[#ECEAE2]' }}"
                      ></div>
                    </div>
                    <div class="w-full border-t border-[#E6E4DD] mt-2 pt-2 text-center">
                      <span class="text-[11px] font-medium text-[#6E716A]">{{ $hourLabel }}</span>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>

          <!-- Recent Appointments Snapshot -->
          <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6E4DD] pb-3">
              <div>
                <h3 class="text-sm font-bold text-[#1C1C1B]">Recent Appointments</h3>
                <p class="text-[11px] text-[#6E716A]">Latest active &amp; scheduled visits</p>
              </div>
              <div class="flex items-center gap-3">
                <div class="flex items-center gap-1 text-[10px] font-semibold" role="group" aria-label="Filter recent appointments by status">
                  <button type="button" data-appt-filter="all" onclick="filterRecentAppointments('all')" class="px-2 py-1 rounded bg-[#14241E] text-white transition">All</button>
                  <button type="button" data-appt-filter="waiting" onclick="filterRecentAppointments('waiting')" class="px-2 py-1 rounded bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD] transition">Waiting</button>
                  <button type="button" data-appt-filter="scheduled" onclick="filterRecentAppointments('scheduled')" class="px-2 py-1 rounded bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD] transition">Scheduled</button>
                  <button type="button" data-appt-filter="completed" onclick="filterRecentAppointments('completed')" class="px-2 py-1 rounded bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD] transition">Completed</button>
                </div>
                @if(Route::has('appointments.index'))
                  <a href="{{ route('appointments.index') }}" class="text-[11px] font-semibold text-[#14241E] hover:underline">
                    View All →
                  </a>
                @endif
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
              @forelse($upcomingAppointments ?? [] as $appt)
                @php
                  $apptCarbon = $appt->scheduled_at ?? $appt->appointment_date ?? $appt->date ?? $appt->created_at;
                  $carbonObj = $apptCarbon ? \Carbon\Carbon::parse($apptCarbon) : null;
                  $formattedTime = $carbonObj ? $carbonObj->format('M d, H:i') : 'Unscheduled';
                  $apptDate = $carbonObj ? $carbonObj->toDateString() : now()->toDateString();
                  $rawStatus = strtolower(trim((string) ($appt->status ?? 'scheduled')));
                  $statusLabel = str_replace('_', ' ', $appt->status ?? 'scheduled');
                  $patientName = $appt->patient?->user?->full_name
                    ?? ($appt->patient?->user ? trim(($appt->patient->user->first_name ?? '') . ' ' . ($appt->patient->user->last_name ?? '')) : null)
                    ?: ($appt->patient_id ? 'Patient #' . $appt->patient_id : 'Walk-in');
                  $doctorName = $appt->doctor?->user?->full_name
                    ? ('Dr. ' . $appt->doctor->user->full_name)
                    : ($appt->doctor?->user ? 'Dr. ' . trim(($appt->doctor->user->first_name ?? '') . ' ' . ($appt->doctor->user->last_name ?? '')) : null);
                  $statusBg = match($rawStatus) {
                    'in_progress' => 'bg-[#EEF2EC] text-[#14241E]',
                    'waiting' => 'bg-[#FDF6B2] text-[#723B13]',
                    'completed' => 'bg-[#EBF5FB] text-[#1B4F72]',
                    default => 'bg-[#F3F1EA] text-[#1C1C1B]',
                  };
                @endphp
                <a
                  href="{{ route('appointments.index', ['date' => $apptDate]) }}"
                  data-appt-status="{{ $rawStatus }}"
                  title="View on Queue Board for {{ $apptDate }}"
                  class="block p-3 rounded-lg bg-[#F9F8F4] hover:bg-[#F3F1EA] border border-transparent hover:border-[#DCDAD0] transition group"
                >
                  <div class="flex items-center justify-between gap-2 mb-1">
                    <p class="font-bold text-[#1C1C1B] truncate group-hover:text-[#14241E]">
                      {{ $patientName }}
                    </p>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold capitalize {{ $statusBg }} shrink-0">
                      {{ $statusLabel }}
                    </span>
                  </div>
                  <div class="flex items-center justify-between text-[11px] text-[#6E716A]">
                    <span>{{ $formattedTime }} @if($doctorName) · {{ $doctorName }} @endif</span>
                    <span class="font-medium text-[#14241E] opacity-0 group-hover:opacity-100 transition">View on board →</span>
                  </div>
                </a>
              @empty
                <p class="text-[11px] text-[#6E716A] text-center py-3 md:col-span-2">No active appointments in this window.</p>
              @endforelse
              <p id="noFilteredAppointmentsMsg" class="hidden text-[11px] text-[#6E716A] text-center py-4 md:col-span-2">
                No recent appointments match this status.
              </p>
            </div>
          </div>

        </div>

        <!-- Right Column: Patient Status + Source + System & Clinic Status -->
        <div class="space-y-6">

          <!-- Patient Status -->
          <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
            <div>
              <h3 class="text-sm font-bold text-[#1C1C1B]">Patient Status</h3>
            </div>

            <div class="space-y-3.5 text-xs">
              @foreach($statusBars as $label => $val)
                @php
                  $barPercent = $val > 0 ? min(100, max(8, round(($val / $totalStatusCount) * 100))) : 0;
                  $barColor = match($label) {
                    'Complete' => 'bg-emerald-600',
                    'Waiting' => 'bg-[#E05252]',
                    'In Room' => 'bg-[#14241E]',
                    'No-show' => 'bg-amber-500',
                    'Cancelled' => 'bg-stone-400',
                    default => 'bg-[#14241E]',
                  };
                @endphp
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between">
                    <span class="font-semibold text-[#1C1C1B]">{{ $label }}</span>
                    <span class="font-bold text-[#1C1C1B]">{{ $val }}</span>
                  </div>
                  <div class="w-full h-2 rounded-full bg-[#ECEAE2] overflow-hidden">
                    <div class="h-full rounded-full {{ $barColor }} transition-all duration-300" data-bar-width="{{ $barPercent }}"></div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>

          <!-- Source -->
          <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
            <div>
              <h3 class="text-sm font-bold text-[#1C1C1B]">Source</h3>
            </div>

            <div class="grid grid-cols-2 gap-3 text-center">
              <div class="p-4 rounded-xl bg-[#FDF2F2] border border-[#F6DADA]">
                <p class="text-2xl font-bold text-[#D9534F]">{{ $scheduledSourceCount }}</p>
                <p class="text-[11px] font-semibold text-[#D9534F] mt-1">Appointments</p>
              </div>
              <div class="p-4 rounded-xl bg-[#F6F6F4] border border-[#E6E4DD]">
                <p class="text-2xl font-bold text-[#1C1C1B]">{{ $walkInSourceCount }}</p>
                <p class="text-[11px] font-semibold text-[#6E716A] mt-1">Walk-Ins</p>
              </div>
            </div>
          </div>

          <!-- System & Clinic Status -->
          <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
            <div class="border-b border-[#E6E4DD] pb-3">
              <h3 class="text-sm font-bold text-[#1C1C1B]">System &amp; Clinic Status</h3>
              <p class="text-[11px] text-[#6E716A]">Live operational summary</p>
            </div>

            <div class="space-y-3 text-xs">
              <div class="flex items-center justify-between p-3 rounded-lg bg-[#F9F8F4]">
                <span class="font-medium text-[#1C1C1B]">Database Status</span>
                <span class="px-2 py-0.5 rounded bg-[#EEF2EC] text-[#14241E] font-semibold text-[11px]">Connected</span>
              </div>
              <div class="flex items-center justify-between p-3 rounded-lg bg-[#F9F8F4]">
                <span class="font-medium text-[#1C1C1B]">Active Appointments</span>
                <span class="font-bold text-[#1C1C1B]">{{ $appointmentCount }}</span>
              </div>
              <div class="flex items-center justify-between p-3 rounded-lg bg-[#F9F8F4]">
                <span class="font-medium text-[#1C1C1B]">Assigned Beds</span>
                <span class="font-bold text-[#1C1C1B]">{{ $bedCount }}</span>
              </div>
              <div class="flex items-center justify-between p-3 rounded-lg bg-[#F9F8F4]">
                <span class="font-medium text-[#1C1C1B]">Completion Rate</span>
                <span class="font-bold text-[#14241E]">
                  {{ $appointmentCount > 0 ? round(($completedCount / $appointmentCount) * 100) . '%' : '0%' }}
                </span>
              </div>
            </div>
          </div>

        </div>

      </div>

    </main>
  </div>

  <!-- BROADCAST ALERT MODAL -->
  <div id="broadcastModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white w-full max-w-md rounded-2xl border border-[#E6E4DD] p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-base font-bold text-[#1C1C1B]">Broadcast Clinic Alert</h3>
          <p class="text-[11px] text-[#6E716A]">Pick a quick preset or type a custom notice (up to 12 hrs)</p>
        </div>
        <button type="button" onclick="closeBroadcastModal()" class="text-xs text-[#6E716A] hover:text-[#1C1C1B] font-semibold">
          ✕
        </button>
      </div>

      <!-- Quick Presets -->
      <div class="space-y-1.5">
        <p class="text-[10px] font-bold uppercase tracking-wider text-[#6E716A]">Quick Presets</p>
        <div class="flex flex-wrap gap-1.5 text-[11px]">
          <button
            type="button"
            onclick="useBroadcastPreset('Outpatient queue running ~15 mins behind schedule.')"
            class="px-2.5 py-1 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] hover:bg-[#EEF2EC] transition"
          >
            +15m Queue Delay
          </button>
          <button
            type="button"
            onclick="useBroadcastPreset('Laboratory results processing slightly delayed; urgent orders prioritized.')"
            class="px-2.5 py-1 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] hover:bg-[#EEF2EC] transition"
          >
            Lab Delay
          </button>
          <button
            type="button"
            onclick="useBroadcastPreset('Shift handover in progress across nursing and front-desk stations.')"
            class="px-2.5 py-1 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] hover:bg-[#EEF2EC] transition"
          >
            Shift Handover
          </button>
        </div>
      </div>

      <form method="POST" action="{{ route('dashboard.broadcast') }}" class="space-y-4">
        @csrf
        <div>
          <label for="broadcastMessageInput" class="block text-xs font-semibold text-[#1C1C1B] mb-1">
            Alert Message
          </label>
          <textarea
            id="broadcastMessageInput"
            name="message"
            rows="3"
            maxlength="280"
            required
            placeholder="Type a clinic-wide notice..."
            class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-xs text-[#1C1C1B] outline-none focus:border-[#14241E]"
          ></textarea>
        </div>
        <div class="flex items-center justify-end gap-2 text-xs">
          <button
            type="button"
            onclick="closeBroadcastModal()"
            class="px-4 py-2 rounded-lg border border-[#E6E4DD] text-[#1C1C1B] font-semibold hover:bg-[#F9F8F4] transition"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
          >
            Send Notice
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    document.querySelectorAll('[data-bar-height]').forEach((el) => {
      const pct = Number(el.getAttribute('data-bar-height') || 0);
      requestAnimationFrame(() => {
        el.style.height = `${pct}%`;
      });
    });

    document.querySelectorAll('[data-bar-width]').forEach((el) => {
      const pct = Number(el.getAttribute('data-bar-width') || 0);
      requestAnimationFrame(() => {
        el.style.width = `${pct}%`;
      });
    });

    function openBroadcastModal() {
      const modal = document.getElementById('broadcastModal');
      if (!modal) return;
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      document.getElementById('broadcastMessageInput')?.focus();
    }

    function closeBroadcastModal() {
      const modal = document.getElementById('broadcastModal');
      if (!modal) return;
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    function useBroadcastPreset(text) {
      const input = document.getElementById('broadcastMessageInput');
      if (!input) return;
      input.value = text;
      input.focus();
    }

    function filterRecentAppointments(status) {
      document.querySelectorAll('[data-appt-filter]').forEach((btn) => {
        const active = btn.getAttribute('data-appt-filter') === status;
        btn.classList.toggle('bg-[#14241E]', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('bg-[#F3F1EA]', !active);
        btn.classList.toggle('text-[#1C1C1B]', !active);
      });

      let visibleCount = 0;
      document.querySelectorAll('[data-appt-status]').forEach((card) => {
        const cardStatus = card.getAttribute('data-appt-status');
        const matches = status === 'all' || cardStatus === status;
        card.classList.toggle('hidden', !matches);
        if (matches) visibleCount++;
      });

      const emptyMsg = document.getElementById('noFilteredAppointmentsMsg');
      if (emptyMsg) {
        emptyMsg.classList.toggle('hidden', visibleCount > 0);
      }
    }

  </script>

  @if($isDashAdmin)
    @include('partials.maintenance-modal')
  @endif
</body>
</html>
