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
      background-color: #F9F8F4;
      color: #1C1C1B;
    }
    /* Subtle custom scrollbars */
    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    ::-webkit-scrollbar-track {
      background: #F9F8F4;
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
<body class="h-screen overflow-hidden flex antialiased bg-[#F9F8F4] text-[#1C1C1B]">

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
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('dashboard*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
          </svg>
          <span>Dashboard</span>
        </a>
        @if(auth()->user()?->canAccessDoctorsSection())
          <a href="{{ route('doctors.index') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('doctors.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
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
        <a href="{{ route('appointments.index') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('appointments.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4" />
            <path d="M8 2v4" />
            <path d="M3 10h18" />
          </svg>
          <span>Appointments</span>
        </a>
        <a href="{{ route('operations.index') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg {{ request()->routeIs('operations.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white transition' }}">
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
        <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-2.5 py-2 rounded-lg transition {{ request()->routeIs('users.*') ? 'bg-white/15 text-white font-semibold' : 'text-[#C4C7BE] hover:bg-white/10 hover:text-white' }}">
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
        <p class="text-xs font-bold text-white mt-0.5">{{ auth()->user()->full_name ?? 'Alisher / Lead' }}</p>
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
    <header class="h-14 bg-white border-b border-[#E6E4DD] px-8 flex items-center justify-between shrink-0">
      <div class="flex items-center gap-3">
        <span class="text-xs font-semibold text-[#1C1C1B]">@yield('header_title', 'Clinical Workspace')</span>
        @hasSection('header_badge')
          @yield('header_badge')
        @endif
      </div>
      <div class="flex items-center gap-3">
        @yield('header_actions')
      </div>
    </header>

    <!-- SCROLLABLE PAGE BODY -->
    <main class="flex-1 p-8 space-y-6 overflow-y-auto">
      @if(session('status'))
        <div class="px-4 py-3 rounded-xl bg-[#EEF2EC] border border-[#D4DDD0] text-[#14241E] text-xs font-semibold">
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
