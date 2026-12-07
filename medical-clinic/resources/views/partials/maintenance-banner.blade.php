@php
  $maintenanceNotice = \Illuminate\Support\Facades\Cache::get(\App\Http\Controllers\MaintenanceNoticeController::CACHE_KEY);
  $currentUser = auth()->user();
  $isAdminUser = $currentUser && (
      strtolower(trim((string) ($currentUser->role ?? ''))) === 'admin'
      || (method_exists($currentUser, 'isAdmin') && $currentUser->isAdmin())
  );
@endphp

@if($maintenanceNotice && !empty($maintenanceNotice['starts_at']))
  <div
    id="qms-maintenance-banner"
    data-starts-at="{{ $maintenanceNotice['starts_at'] }}"
    class="w-full bg-[#FEF3C7] border-b border-[#F59E0B]/40 text-[#78350F] px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs"
  >
    <div class="flex items-center gap-2.5 min-w-0">
      <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#F59E0B] text-white font-bold text-[11px] shrink-0">
        !
      </span>
      <p class="font-medium truncate">
        <span class="font-bold uppercase tracking-wider text-[10px] mr-1.5 px-1.5 py-0.5 rounded bg-[#FDE68A] text-[#78350F]">
          Maintenance Notice
        </span>
        {{ $maintenanceNotice['message'] }}
        <span class="text-[#92400E] ml-1">
          (Starts {{ $maintenanceNotice['starts_at_formatted'] }} · Est. {{ $maintenanceNotice['duration_minutes'] }} min)
        </span>
      </p>
    </div>

    <div class="flex items-center gap-3 shrink-0">
      <div class="flex items-center gap-1.5 bg-[#14241E] text-white px-3 py-1 rounded-full font-mono text-[11px] font-semibold">
        <span class="text-[#A3B18A] text-[10px] uppercase">Closes in:</span>
        <span id="qms-maintenance-countdown">Calculating...</span>
      </div>

      @if($isAdminUser)
        <form method="POST" action="{{ route('maintenance-notice.destroy') }}" class="inline">
          @csrf
          @method('DELETE')
          <button
            type="submit"
            title="Dismiss maintenance notice"
            class="px-2 py-1 rounded bg-[#FDE68A] hover:bg-[#FCD34D] text-[#78350F] font-semibold text-[11px] transition"
          >
            Clear
          </button>
        </form>
      @endif
    </div>
  </div>

  <script>
    (function () {
      const banner = document.getElementById('qms-maintenance-banner');
      const display = document.getElementById('qms-maintenance-countdown');
      if (!banner || !display) return;

      const targetTime = new Date(banner.dataset.startsAt).getTime();

      function updateCountdown() {
        const diff = targetTime - Date.now();
        if (isNaN(targetTime)) {
          display.textContent = 'Soon';
          return;
        }
        if (diff <= 0) {
          display.textContent = 'Maintenance Starting Now';
          return;
        }

        const totalSeconds = Math.floor(diff / 1000);
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        const pad = (n) => String(n).padStart(2, '0');
        display.textContent = days > 0
          ? `${days}d ${pad(hours)}h ${pad(minutes)}m ${pad(seconds)}s`
          : `${pad(hours)}h ${pad(minutes)}m ${pad(seconds)}s`;
      }

      updateCountdown();
      setInterval(updateCountdown, 1000);
    })();
  </script>
@endif
