<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Waiting Lobby Monitor | QMS Clinical</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      background-color: #14241E;
      color: #FFFFFF;
    }
  </style>
</head>
<body class="h-screen overflow-hidden flex flex-col antialiased bg-[#14241E] text-white">

  @php
    $activeAppointments = $appointments->where('status', 'in_progress')->values();
    $queueAppointments = $appointments->whereIn('status', ['waiting', 'scheduled'])->values();
    // Going "back" to the login or register page would bounce straight to this lobby again
    $previousUrl = url()->previous();
    $previousIsUsable = $previousUrl
      && $previousUrl !== url()->current()
      && ! in_array(strtok($previousUrl, '?'), [route('login'), route('register')], true);
    $fallbackBackUrl = $previousIsUsable
      ? $previousUrl
      : route(auth()->user()?->homeRouteName() ?? 'operations.index');
  @endphp

  <!-- Lobby Top Bar -->
  <header class="h-16 px-8 border-b border-white/10 flex items-center justify-between shrink-0 bg-[#0F1C17]">
    <div class="flex items-center gap-4">
      <div class="w-10 h-10 rounded-lg bg-white text-[#14241E] flex items-center justify-center font-bold text-2xl">
        Q
      </div>
      <div>
        <h1 class="text-base font-bold uppercase tracking-wider text-white">QMS Clinical — Waiting Lobby Monitor</h1>
        <p class="text-xs text-[#A3A89E]">Outpatient Clinic Queue &amp; Doctor Room Telemetry</p>
      </div>
    </div>

    <div class="flex items-center gap-3">
      <div class="text-right mr-2">
        <p id="lobbyLiveClock" class="font-mono font-bold text-xl text-emerald-400">00:00:00</p>
        <p class="text-[10px] uppercase tracking-wider text-[#A3A89E]">{{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</p>
      </div>
      <button
        type="button"
        id="btn-toggle-chime"
        onclick="toggleChimeAudio()"
        class="px-3.5 py-2 rounded-lg border border-white/20 text-xs font-semibold text-[#E6E4DD] hover:bg-white/10 transition"
        title="Toggle Calling Chime Sound"
      >
        <span id="chimeStatusText">Chime: On</span>
      </button>
      <button
        type="button"
        onclick="toggleLobbyFullscreen()"
        class="px-3.5 py-2 rounded-lg border border-white/20 text-xs font-semibold text-[#E6E4DD] hover:bg-white/10 transition flex items-center gap-1.5"
        title="Toggle Fullscreen"
      >
        <span>⛶</span>
        <span>Fullscreen</span>
      </button>
      <button
        type="button"
        onclick="goBackFromLobby()"
        class="px-4 py-2 rounded-lg border border-white/20 text-xs font-semibold text-[#E6E4DD] hover:bg-white/10 transition"
      >
        ← Back
      </button>
    </div>
  </header>

  <!-- Lobby Split View -->
  <main class="flex-1 p-8 grid grid-cols-1 md:grid-cols-2 gap-8 overflow-y-auto">
    <!-- Left: Now Calling / Active in Consultations -->
    <div class="bg-[#182C24] p-6 rounded-2xl border border-white/10 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between border-b border-white/10 pb-4 mb-6">
          <div class="flex items-center gap-2.5">
            <span class="w-3 h-3 rounded-full bg-emerald-400 animate-ping"></span>
            <h2 class="text-lg font-bold tracking-wider uppercase text-emerald-400">Now Calling / In Consultation</h2>
          </div>
          <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Active</span>
        </div>

        <div id="lobby-active-list" class="space-y-4">
          @forelse($activeAppointments as $appt)
            <div class="p-5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-between">
              <div class="flex items-center gap-5">
                <span class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0F1C17] font-mono font-bold text-3xl">
                  #{{ sprintf('%02d', $appt->queue_number) }}
                </span>
                <div>
                  <p class="font-bold text-xl text-white">{{ $appt->patient?->user?->full_name ?? 'Unknown Patient' }}</p>
                  <p class="text-xs text-emerald-300 font-medium mt-0.5">
                    Dr. {{ $appt->doctor?->user?->last_name ?? 'Doctor' }} ({{ $appt->doctor?->department?->name ?? 'General' }})
                  </p>
                </div>
              </div>
              <div class="text-right">
                <p class="text-[10px] uppercase tracking-wider text-emerald-300">Proceed To</p>
                <p class="font-bold text-lg text-white">{{ $appt->doctor?->consultation_room ?? 'Suite 101' }}</p>
              </div>
            </div>
          @empty
            <div class="p-8 text-center text-white/40 border border-dashed border-white/10 rounded-xl">
              No active consultation calls right now.
            </div>
          @endforelse
        </div>
      </div>

      <div class="p-4 rounded-xl bg-white/5 border border-white/10 text-xs text-[#A3A89E] flex items-center justify-between mt-6">
        <span>🔊 Audio chime sounds automatically upon ticket call</span>
        <span class="text-emerald-400 font-mono">Live Sync</span>
      </div>
    </div>

    <!-- Right: Next In Line (Waiting Queue & Upcoming) -->
    <div class="bg-[#182C24] p-6 rounded-2xl border border-white/10 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between border-b border-white/10 pb-4 mb-6">
          <div class="flex items-center gap-2.5">
            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
            <h2 class="text-lg font-bold tracking-wider uppercase text-white">Queue &amp; Upcoming Visits</h2>
          </div>
          <span id="lobby-queue-count-pill" class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
            {{ $queueAppointments->count() }} in Queue
          </span>
        </div>

        <div id="lobby-waiting-list" class="space-y-3">
          @forelse($queueAppointments as $appt)
            @php
              $isWaiting = $appt->status === 'waiting';
              $waitText = $appt->telemetry['wait_text'] ?? ($isWaiting ? 'Waiting' : 'Scheduled');
              $scheduledTime = \Carbon\Carbon::parse($appt->scheduled_at)->format('H:i');
            @endphp
            <div class="p-4 rounded-xl bg-white/5 border border-white/10 flex items-center justify-between">
              <div class="flex items-center gap-4">
                <span class="px-3 py-1.5 rounded-lg {{ $isWaiting ? 'bg-amber-400/20 text-amber-300 border border-amber-400/30' : 'bg-white/10 text-white/80 border border-white/10' }} font-mono font-bold text-lg">
                  #{{ sprintf('%02d', $appt->queue_number) }}
                </span>
                <div>
                  <p class="font-bold text-base text-white">{{ $appt->patient?->user?->full_name ?? 'Unknown Patient' }}</p>
                  <p class="text-[11px] text-[#A3A89E]">
                    Dr. {{ $appt->doctor?->user?->last_name ?? 'Doctor' }} · {{ $isWaiting ? $waitText : 'Scheduled for ' . $scheduledTime }}
                  </p>
                </div>
              </div>
              <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ $isWaiting ? 'bg-amber-500/20 text-amber-300' : 'bg-white/10 text-white/70' }}">
                {{ $isWaiting ? 'In Lobby' : 'Scheduled' }}
              </span>
            </div>
          @empty
            <div class="p-8 text-center text-white/40 border border-dashed border-white/10 rounded-xl">
              No patients waiting or scheduled in the lobby queue.
            </div>
          @endforelse
        </div>
      </div>

      <div class="p-4 rounded-xl bg-white/5 border border-white/10 text-xs text-[#A3A89E] text-center mt-6">
        Please check in with reception or proceed to your assigned Consultation Suite when your ticket number is called.
      </div>
    </div>
  </main>

  <script>
    const selectedDate = @json($selectedDate);
    const fallbackBackUrl = @json($fallbackBackUrl);
    let chimeAudioEnabled = localStorage.getItem('qms_chime_enabled') !== '0';
    let lastActiveIds = new Set(@json($activeAppointments->pluck('id')->values()));

    function goBackFromLobby() {
      if (document.fullscreenElement) {
        document.exitFullscreen?.().catch(() => {});
      }

      window.location.href = fallbackBackUrl;
    }

    function updateChimeUI() {
      const text = document.getElementById('chimeStatusText');
      if (text) {
        text.textContent = chimeAudioEnabled ? 'Chime: On' : 'Chime: Off';
      }
    }
    updateChimeUI();

    function toggleChimeAudio() {
      chimeAudioEnabled = !chimeAudioEnabled;
      localStorage.setItem('qms_chime_enabled', chimeAudioEnabled ? '1' : '0');
      updateChimeUI();
      if (chimeAudioEnabled) {
        playCallingChime();
      }
    }

    function playCallingChime() {
      if (!chimeAudioEnabled) return;
      try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const now = ctx.currentTime;
        [
          { freq: 523.25, time: 0, duration: 0.25 },
          { freq: 659.25, time: 0.22, duration: 0.45 },
        ].forEach((tone) => {
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(tone.freq, now + tone.time);
          gain.gain.setValueAtTime(0.001, now + tone.time);
          gain.gain.exponentialRampToValueAtTime(0.25, now + tone.time + 0.03);
          gain.gain.exponentialRampToValueAtTime(0.001, now + tone.time + tone.duration);
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.start(now + tone.time);
          osc.stop(now + tone.time + tone.duration);
        });
      } catch (e) {}
    }

    function toggleLobbyFullscreen() {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.().catch(() => {});
      } else {
        document.exitFullscreen?.().catch(() => {});
      }
    }

    function updateLobbyClock() {
      const el = document.getElementById('lobbyLiveClock');
      if (el) {
        el.textContent = new Date().toTimeString().slice(0, 8);
      }
    }
    updateLobbyClock();
    setInterval(updateLobbyClock, 1000);

    function escapeHtml(text) {
      if (text === null || text === undefined) return '';
      const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
      return String(text).replace(/[&<>"']/g, (m) => map[m]);
    }

    function renderLobbyPanels(appts) {
      const activeList = document.getElementById('lobby-active-list');
      const waitingList = document.getElementById('lobby-waiting-list');
      const queuePill = document.getElementById('lobby-queue-count-pill');

      const active = (appts || []).filter((a) => a.status === 'in_progress');
      const queued = (appts || []).filter((a) => a.status === 'waiting' || a.status === 'scheduled');

      const newCall = active.some((a) => !lastActiveIds.has(a.id));
      if (newCall) {
        playCallingChime();
      }
      lastActiveIds = new Set(active.map((a) => a.id));

      if (queuePill) {
        queuePill.textContent = `${queued.length} in Queue`;
      }

      if (active.length === 0) {
        activeList.innerHTML = `<div class="p-8 text-center text-white/40 border border-dashed border-white/10 rounded-xl">No active consultation calls right now.</div>`;
      } else {
        activeList.innerHTML = active.map((a) => `
          <div class="p-5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-between">
            <div class="flex items-center gap-5">
              <span class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0F1C17] font-mono font-bold text-3xl">
                #${escapeHtml(a.queue_number)}
              </span>
              <div>
                <p class="font-bold text-xl text-white">${escapeHtml(a.patient_name)}</p>
                <p class="text-xs text-emerald-300 font-medium mt-0.5">${escapeHtml(a.doctor_name)} (${escapeHtml(a.department)})</p>
              </div>
            </div>
            <div class="text-right">
              <p class="text-[10px] uppercase tracking-wider text-emerald-300">Proceed To</p>
              <p class="font-bold text-lg text-white">${escapeHtml(a.consultation_room || 'Suite 101')}</p>
            </div>
          </div>
        `).join('');
      }

      if (queued.length === 0) {
        waitingList.innerHTML = `<div class="p-8 text-center text-white/40 border border-dashed border-white/10 rounded-xl">No patients waiting or scheduled in the lobby queue.</div>`;
      } else {
        waitingList.innerHTML = queued.slice(0, 8).map((a) => {
          const isWaiting = a.status === 'waiting';
          const badgeClass = isWaiting
            ? 'bg-amber-400/20 text-amber-300 border border-amber-400/30'
            : 'bg-white/10 text-white/80 border border-white/10';
          const statusText = isWaiting ? 'In Lobby' : 'Scheduled';
          const subText = isWaiting ? (a.wait_text || 'Waiting') : `Scheduled for ${a.scheduled_time}`;

          return `
            <div class="p-4 rounded-xl bg-white/5 border border-white/10 flex items-center justify-between">
              <div class="flex items-center gap-4">
                <span class="px-3 py-1.5 rounded-lg ${badgeClass} font-mono font-bold text-lg">
                  #${escapeHtml(a.queue_number)}
                </span>
                <div>
                  <p class="font-bold text-base text-white">${escapeHtml(a.patient_name)}</p>
                  <p class="text-[11px] text-[#A3A89E]">${escapeHtml(a.doctor_name)} · ${escapeHtml(subText)}</p>
                </div>
              </div>
              <span class="px-2.5 py-1 rounded text-[11px] font-semibold ${isWaiting ? 'bg-amber-500/20 text-amber-300' : 'bg-white/10 text-white/70'}">
                ${statusText}
              </span>
            </div>
          `;
        }).join('');
      }
    }

    async function fetchLobbyFeed() {
      try {
        const url = new URL('{{ route("appointments.index") }}', window.location.origin);
        url.searchParams.set('feed', '1');
        if (selectedDate) url.searchParams.set('date', selectedDate);

        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (data.appointments) {
          renderLobbyPanels(data.appointments);
        }
      } catch (e) {}
    }

    setInterval(fetchLobbyFeed, 5000);
  </script>
</body>
</html>
