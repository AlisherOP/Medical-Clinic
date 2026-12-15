<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'QMS Clinical — Hospital Operations')</title>

  <!-- Tailwind CSS & Aura Design System Typography -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      background-color: #F6F5F0;
      color: #1C1C1B;
    }
    /* Subtle custom scrollbars */
    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    ::-webkit-scrollbar-track {
      background: #F6F5F0;
    }
    ::-webkit-scrollbar-thumb {
      background: #D4DDD0;
      border-radius: 3px;
    }
    ::-webkit-scrollbar-thumb:hover {
      background: #A3A89E;
    }
  </style>

  @yield('styles')
</head>
<body class="h-screen overflow-hidden flex antialiased bg-[#F6F5F0] text-[#1C1C1B]">

  <!-- LEFT PERSISTENT SIDEBAR (Deep Forest #14241E + QMS Navigation) -->
  <aside class="w-72 bg-[#14241E] text-[#E6E4DD] flex flex-col justify-between p-5 h-screen shrink-0">
    <div class="space-y-5 min-h-0">
      <!-- Brand Header -->
      <div class="flex items-center gap-3.5 px-2 pb-4 border-b border-white/10">
        <div class="w-10 h-10 rounded-xl bg-[#E6E4DD] text-[#14241E] flex items-center justify-center font-bold text-2xl shadow-sm">
          Q
        </div>
        <div>
          <h1 class="text-base font-bold tracking-wide text-white uppercase">QMS Clinical</h1>
          <p class="text-xs text-[#A3A89E]">Operations &amp; Registry</p>
        </div>
      </div>

      @php
        $fallbackHomeRoute = auth()->user()?->canAccessDashboardSection()
          ? route('dashboard')
          : route('appointments.index');
      @endphp

      <!-- Navigation Links -->
      <nav class="space-y-1 text-sm font-medium">
        @if(auth()->user()?->canAccessDashboardSection())
          <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="3" y="3" width="7" height="7" rx="1" />
              <rect x="14" y="3" width="7" height="7" rx="1" />
              <rect x="14" y="14" width="7" height="7" rx="1" />
              <rect x="3" y="14" width="7" height="7" rx="1" />
            </svg>
            <span>Dashboard</span>
          </a>
        @endif
        @if(auth()->user()?->canAccessDoctorsSection())
          <a href="{{ route('doctors.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('doctors.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3" />
              <path d="M8 15v1a6 6 0 0 0 6 6a6 6 0 0 0 6-6v-4" />
              <circle cx="20" cy="10" r="2" />
            </svg>
            <span>Doctors</span>
          </a>
        @endif
        <a href="{{ Route::has('services.index') ? route('services.index') : $fallbackHomeRoute . '#services' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('services.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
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
        <a href="{{ route('appointments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('appointments.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4" />
            <path d="M8 2v4" />
            <path d="M3 10h18" />
          </svg>
          <span>Appointments</span>
        </a>
        <a href="{{ route('operations.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('operations.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <polyline points="12 6 12 12 16 14" />
          </svg>
          <span>Operation Schedule</span>
        </a>
        @if(auth()->user()?->canAccessAnalyticsSection())
          <a href="{{ Route::has('analytics.index') ? route('analytics.index') : $fallbackHomeRoute . '#analytics' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('analytics.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M3 3v18h18" />
              <path d="M8 17V9" />
              <path d="M13 17V5" />
              <path d="M18 17v-3" />
            </svg>
            <span>Analytics</span>
          </a>
        @endif
        @if(auth()->user()?->canAccessUsersSection())
          <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('users.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white' }}">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <span>Users &amp; Entries</span>
          </a>
        @endif
        @if(auth()->user()?->canAccessAuditLogsSection())
          <a href="{{ Route::has('audit-logs.index') ? route('audit-logs.index') : $fallbackHomeRoute . '#audit-logs' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('audit-logs.*') ? 'bg-white/15 text-white font-semibold border-l-2 border-[#74A88E]' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
              <path d="m9 12 2 2 4-4" />
            </svg>
            <span>Audit Logs</span>
          </a>
        @endif
      </nav>
    </div>

    <!-- Signed-In User Footer -->
    <div class="pt-4 border-t border-white/10 space-y-3">
      <div class="px-2">
        <p class="text-xs uppercase tracking-wider text-[#A3A89E]">Signed in as</p>
        <p class="text-sm font-bold text-white mt-0.5">{{ auth()->user()->full_name ?? auth()->user()->name ?? 'Aslan Rahmatulloev' }}</p>
        <p class="text-xs text-[#74A88E] font-medium capitalize">{{ auth()->user()->role ?? 'admin' }}</p>
      </div>
      @if(Route::has('logout'))
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-lg border border-white/15 text-sm font-medium text-[#E6E4DD] hover:bg-white/10 transition cursor-pointer">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
              <polyline points="16 17 21 12 16 7" />
              <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
            <span>Sign Out</span>
          </button>
        </form>
      @else
        <a href="#" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-lg border border-white/15 text-sm font-medium text-[#E6E4DD] hover:bg-white/10 transition">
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
    <header class="h-16 bg-white border-b border-[#E6E4DD] px-8 flex items-center justify-between shrink-0">
      <div class="flex items-center gap-3">
        <span class="w-2 h-2 rounded-full bg-[#2E6F56]"></span>
        <span class="text-sm font-bold tracking-tight text-[#14241E]">@yield('header_title', 'Clinical Workspace')</span>
        @hasSection('header_badge')
          @yield('header_badge')
        @endif
      </div>
      <div class="flex items-center gap-3">
        @yield('header_actions')
      </div>
    </header>

    <!-- SCROLLABLE PAGE BODY -->
    <main class="flex-1 p-8 space-y-6 overflow-y-auto bg-[#F6F5F0]">
      @if(session('status'))
        <div class="px-4 py-3.5 rounded-xl bg-[#EEF2EC] border border-[#D4DDD0] text-[#14241E] text-sm font-semibold shadow-2xs">
          {{ session('status') }}
        </div>
      @endif

      @yield('content')
    </main>
  </div>

  @yield('modals')

  @yield('scripts')
</body>
</html>
