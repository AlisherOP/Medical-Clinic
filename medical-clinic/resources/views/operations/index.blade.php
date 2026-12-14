@extends('layouts.app')

@section('title', 'Operation Schedule & Theatre Monitoring | QMS Clinical')

@section('header_title', 'Operation Schedule')

@section('content')
  <!-- OVERVIEW HEADER + DATE FILTER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Surgical Theatre &amp; Real-Time Scheduling</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">Operation Schedule &amp; Theatre Monitoring</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        Live surgical caseload tracking, operating theatre capacity, and procedural audit logs.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
      <div class="flex items-center gap-2">
        <label for="operation-date" class="text-xs font-semibold text-[#6E716A]">Schedule Date:</label>
        <input
          type="date"
          id="operation-date"
          value="{{ $selectedDate }}"
          onchange="applyDateFilter()"
          class="px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E] font-medium"
        >
      </div>
      <button
        type="button"
        onclick="fetchLiveMetrics()"
        class="px-4 py-2 rounded-lg bg-white border border-[#E6E4DD] text-[#1C1C1B] font-semibold hover:bg-[#F9F8F4] transition flex items-center gap-1.5"
      >
        <span>Refresh Now</span>
      </button>
      @if($canManageOperations)
        <button
          type="button"
          onclick="openOperationModal()"
          class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition flex items-center gap-1.5"
        >
          <span>+ Schedule Operation</span>
        </button>
      @else
        <span class="px-3 py-2 rounded-lg bg-[#F3F1EA] border border-[#E2DFD5] text-[11px] font-semibold text-[#6E716A]">
          View-Only Access
        </span>
      @endif
    </div>
  </div>

  <!-- THEATRE STATUS BANNER -->
  <div class="bg-[#F3F1EA] p-4 rounded-xl border border-[#E2DFD5] flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <div>
        <p class="text-xs font-bold text-[#1C1C1B]">Operating Suite Telemetry</p>
        <p class="text-[11px] text-[#6E716A]">Continuous sync across scheduled surgical procedures, live theatre blocks, and postoperative updates.</p>
      </div>
    </div>
    <div class="flex items-center gap-2 text-xs">
      <span class="px-3 py-1.5 rounded-lg bg-white border border-[#E6E4DD] text-[11px] font-semibold text-[#1C1C1B] flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
        Continuous OR Sync
      </span>
    </div>
  </div>

  <!-- THE 4 REAL-TIME TOP METRIC BARS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

    <!-- 1. Today's Caseload (Emergency Priority) -->
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="text-[11px] font-semibold text-[#6E716A] uppercase tracking-wider">1. Today's Caseload</span>
        </div>
        <p class="text-3xl font-bold text-[#1C1C1B]" id="kpi-caseload-total">
          {{ $metrics['caseload']['total'] }} <span class="text-sm font-sans font-medium text-[#6E716A]">Cases</span>
        </p>
      </div>
      <div class="mt-4 pt-3 border-t border-[#F0EFEA] flex items-center gap-2 flex-wrap text-xs">
        <span class="px-2 py-0.5 rounded font-semibold text-[11px] bg-[#F9EAEA] text-[#8B2626]" id="kpi-caseload-emergency">
          🚨 {{ $metrics['caseload']['emergency'] }} Emergency
        </span>
        <span class="text-[11px] text-[#6E716A]" id="kpi-caseload-elective">
          ({{ $metrics['caseload']['elective'] }} Elective)
        </span>
      </div>
    </div>

    <!-- 2. Today's Completed (Pending Active) -->
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="text-[11px] font-semibold text-[#6E716A] uppercase tracking-wider">2. Today's Completed</span>
        </div>
        <p class="text-3xl font-bold text-[#14241E]" id="kpi-completed-count">
          {{ $metrics['completed']['completed'] }} <span class="text-sm font-sans font-medium text-[#6E716A]">Done</span>
        </p>
      </div>
      <div class="mt-4 pt-3 border-t border-[#F0EFEA] flex items-center gap-2 flex-wrap text-xs">
        <span class="px-2 py-0.5 rounded font-semibold text-[11px] bg-[#EEF2EC] text-[#14241E]" id="kpi-active-count">
          🔵 {{ $metrics['completed']['active'] }} Active in OR
        </span>
        <span class="px-2 py-0.5 rounded font-semibold text-[11px] bg-[#F3F1EA] text-[#1C1C1B]" id="kpi-pending-count">
          ⏳ {{ $metrics['completed']['pending'] }} Pending
        </span>
      </div>
    </div>

    <!-- 3. Today's Cancelled (Audit logs stored safely) -->
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="text-[11px] font-semibold text-[#6E716A] uppercase tracking-wider">3. Today's Cancelled</span>
        </div>
        <p class="text-3xl font-bold text-[#8B2626]" id="kpi-cancelled-count">
          {{ $metrics['cancelled']['cancelled'] }} <span class="text-sm font-sans font-medium text-[#6E716A]">Cancelled</span>
        </p>
      </div>
      <div class="mt-4 pt-3 border-t border-[#F0EFEA] flex items-center gap-2 text-xs">
        <span class="px-2.5 py-0.5 rounded font-semibold text-[11px] bg-[#F3F1EA] text-[#475569]" id="kpi-audit-status">
          🛡️ {{ $metrics['cancelled']['audit_status'] }}
        </span>
      </div>
    </div>

    <!-- 4. Theatre Utilization (Also Average Duration) -->
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="text-[11px] font-semibold text-[#6E716A] uppercase tracking-wider">4. Theatre Utilization</span>
        </div>
        <p class="text-3xl font-bold text-[#1C1C1B]" id="kpi-utilization-rate">
          {{ $metrics['theatre_utilization']['rate'] }}%
        </p>
        <!-- Progress bar -->
        <div class="w-full h-1.5 bg-[#F3F1EA] rounded-full overflow-hidden mt-3">
          <div
            id="kpi-progress-fill"
            class="h-full bg-[#14241E] rounded-full transition-all duration-500"
            style="width: {{ min(100, $metrics['theatre_utilization']['rate']) }}%;"
          ></div>
        </div>
      </div>
      <div class="mt-4 pt-3 border-t border-[#F0EFEA] flex items-center justify-between text-xs">
        <span class="px-2 py-0.5 rounded font-semibold text-[11px] bg-[#EEF2EC] text-[#14241E]" id="kpi-avg-duration">
          ⏱️ {{ $metrics['theatre_utilization']['avg_duration_minutes'] }} min avg duration
        </span>
        <span class="text-[11px] text-[#6E716A]" id="kpi-theatres-count">
          {{ $metrics['theatre_utilization']['active_theatres'] }} Active ORs
        </span>
      </div>
    </div>

  </div>

  <!-- THEATRE SCHEDULE OVERVIEW & AUDIT SUMMARY -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] p-6 space-y-4">
    <div class="flex items-center justify-between pb-4 border-b border-[#F0EFEA]">
      <div>
        <h3 class="text-base font-bold text-[#1C1C1B]">Operating Room Utilization Protocol</h3>
        <p class="text-xs text-[#6E716A]">Live audit safeguards and operational constraints for OT suites.</p>
      </div>
      <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E]">
        QMS Compliant
      </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
      <div class="p-4 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
        <p class="text-xs font-bold text-[#1C1C1B] mb-1">Emergency Priority Override</p>
        <p class="text-[11px] text-[#6E716A]">
          Immediate booking slot allocation with audit recording. Elective cases are securely deferred with reason capture.
        </p>
      </div>
      <div class="p-4 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
        <p class="text-xs font-bold text-[#1C1C1B] mb-1">Immutable Audit Preservation</p>
        <p class="text-[11px] text-[#6E716A]">
          Audit logs stored safely for every cancelled, modified, or delayed procedure with clinical timestamps.
        </p>
      </div>
      <div class="p-4 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD]">
        <p class="text-xs font-bold text-[#1C1C1B] mb-1">Theatre Utilization Telemetry</p>
        <p class="text-[11px] text-[#6E716A]">
          Automated block utilization calculations based on total booked surgical minutes over standard operating capacity.
        </p>
      </div>
    </div>
  </div>

  <!-- SURGICAL SCHEDULE & THEATRE CASES TABLE -->
  <div class="bg-white rounded-xl border border-[#E6E4DD] overflow-hidden">
    <div class="p-5 border-b border-[#E6E4DD] flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-base font-bold text-[#1C1C1B]">Scheduled Operations &amp; Theatre Cases</h3>
        <p class="text-xs text-[#6E716A]">
          @if($canManageOperations)
            Doctors and administrators can schedule surgical cases and update theatre status.
          @else
            Read-only theatre schedule view. Only doctors and administrators may add or modify cases.
          @endif
        </p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#F9F8F4] text-[#6E716A] font-semibold border-b border-[#E6E4DD]">
          <tr>
            <th class="py-3.5 px-5">Case #</th>
            <th class="py-3.5 px-5">Patient</th>
            <th class="py-3.5 px-5">Type</th>
            <th class="py-3.5 px-5">Time &amp; Duration</th>
            <th class="py-3.5 px-5">Surgeon &amp; Suite</th>
            <th class="py-3.5 px-5">Status</th>
            @if($canManageOperations)
              <th class="py-3.5 px-5 text-right">Actions</th>
            @endif
          </tr>
        </thead>
        <tbody id="operations-table-body" class="divide-y divide-[#E6E4DD]">
          @forelse($operations as $op)
            @php
              $statusBadge = match($op->status) {
                'in_progress' => 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]',
                'completed' => 'bg-[#EBF5FB] text-[#1B4F72] border-[#BFDBFE]',
                'cancelled' => 'bg-[#F9EAEA] text-[#8B2626] border-[#EFC7C7]',
                default => 'bg-[#F3F1EA] text-[#1C1C1B] border-[#E2DFD5]',
              };
            @endphp
            <tr class="hover:bg-[#FAF9F5] transition">
              <td class="py-3.5 px-5 font-mono font-bold text-[#14241E]">#{{ sprintf('%02d', $op->queue_number) }}</td>
              <td class="py-3.5 px-5 font-bold text-[#1C1C1B]">{{ $op->patient?->user?->full_name ?? 'Unknown Patient' }}</td>
              <td class="py-3.5 px-5 capitalize">
                <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $op->type === 'emergency' ? 'bg-[#F9EAEA] text-[#8B2626]' : 'bg-[#F3F1EA] text-[#1C1C1B]' }}">
                  {{ $op->type }}
                </span>
              </td>
              <td class="py-3.5 px-5">
                <p class="font-semibold text-[#1C1C1B]">{{ \Carbon\Carbon::parse($op->scheduled_at)->format('H:i') }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $op->duration_minutes ?? 60 }} mins</p>
              </td>
              <td class="py-3.5 px-5">
                <p class="font-semibold text-[#1C1C1B]">Dr. {{ $op->doctor?->user?->last_name ?? 'Surgeon' }}</p>
                <p class="text-[11px] text-[#6E716A]">{{ $op->doctor?->consultation_room ?? 'OR Suite 1' }}</p>
              </td>
              <td class="py-3.5 px-5">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border capitalize {{ $statusBadge }}">
                  {{ str_replace('_', ' ', $op->status) }}
                </span>
              </td>
              @if($canManageOperations)
                <td class="py-3.5 px-5 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    @if(in_array($op->status, ['scheduled', 'waiting'], true))
                      <button type="button" onclick="updateOperationStatus({{ $op->id }}, 'start')" class="px-2.5 py-1 rounded bg-[#14241E] text-white text-[11px] font-semibold hover:bg-[#1E352C] transition">Start OR</button>
                    @endif
                    @if($op->status === 'in_progress')
                      <button type="button" onclick="updateOperationStatus({{ $op->id }}, 'complete')" class="px-2.5 py-1 rounded bg-emerald-700 text-white text-[11px] font-semibold hover:bg-emerald-800 transition">Complete</button>
                    @endif
                    @if(! in_array($op->status, ['completed', 'cancelled'], true))
                      <button type="button" onclick="updateOperationStatus({{ $op->id }}, 'cancel')" class="px-2.5 py-1 rounded bg-[#F9EAEA] text-[#8B2626] border border-[#EFC7C7] text-[11px] font-semibold hover:bg-[#F3D5D5] transition">Cancel</button>
                    @endif
                  </div>
                </td>
              @endif
            </tr>
          @empty
            <tr>
              <td colspan="{{ $canManageOperations ? 7 : 6 }}" class="py-10 text-center text-[#6E716A]">
                No surgical operations scheduled for this date.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($canManageOperations)
    <!-- SCHEDULE OPERATION MODAL -->
    <div id="operationModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
      <div class="bg-white w-full max-w-md rounded-2xl border border-[#E6E4DD] p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-[#F0EFEA] pb-3">
          <div>
            <h3 class="text-base font-bold text-[#1C1C1B]">Schedule Surgical Operation</h3>
            <p class="text-[11px] text-[#6E716A]">Allocate an operating theatre slot</p>
          </div>
          <button type="button" onclick="closeOperationModal()" class="text-xs text-[#6E716A] hover:text-[#1C1C1B] font-semibold">✕</button>
        </div>

        <div id="op-error" class="hidden p-3 rounded-lg bg-[#F9EAEA] text-[#8B2626] text-xs font-medium"></div>

        <form onsubmit="submitOperationBooking(event)" class="space-y-3 text-xs">
          <div>
            <label class="block font-semibold text-[#1C1C1B] mb-1">Patient</label>
            <select name="patient_id" required class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] outline-none focus:border-[#14241E]">
              <option value="">Select patient...</option>
              @foreach($patients as $pat)
                <option value="{{ $pat->id }}">{{ $pat->user?->full_name ?? 'Patient #' . $pat->id }} ({{ $pat->mrn }})</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block font-semibold text-[#1C1C1B] mb-1">Lead Surgeon</label>
            <select name="doctor_id" required class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] outline-none focus:border-[#14241E]">
              <option value="">Select surgeon...</option>
              @foreach($doctors as $doc)
                <option value="{{ $doc->id }}">Dr. {{ $doc->user?->full_name ?? 'Surgeon #' . $doc->id }} ({{ $doc->department?->name ?? 'Surgery' }})</option>
              @endforeach
            </select>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-[#1C1C1B] mb-1">Type</label>
              <select name="type" required class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] outline-none focus:border-[#14241E]">
                <option value="operation">Operation</option>
                <option value="emergency">Emergency</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-[#1C1C1B] mb-1">Duration (mins)</label>
              <input type="number" name="duration_minutes" value="60" min="15" max="480" required class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] outline-none focus:border-[#14241E]">
            </div>
          </div>
          <div>
            <label class="block font-semibold text-[#1C1C1B] mb-1">Scheduled Date &amp; Time</label>
            <input type="datetime-local" name="scheduled_at" id="op-scheduled-at" required class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] outline-none focus:border-[#14241E]">
          </div>
          <div>
            <label class="block font-semibold text-[#1C1C1B] mb-1">Procedure Notes</label>
            <textarea name="notes" rows="2" placeholder="Optional surgical notes..." class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] outline-none focus:border-[#14241E]"></textarea>
          </div>
          <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="closeOperationModal()" class="px-4 py-2 rounded-lg border border-[#E6E4DD] font-semibold">Cancel</button>
            <button type="submit" id="btn-submit-op" class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition">Schedule Operation</button>
          </div>
        </form>
      </div>
    </div>
  @endif
@endsection

@section('scripts')
<script>
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  const canManageOperations = @json($canManageOperations);

  function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, (m) => map[m]);
  }

  function applyDateFilter() {
    fetchLiveMetrics();
  }

  @if($canManageOperations)
  function openOperationModal() {
    const modal = document.getElementById('operationModal');
    const dateVal = document.getElementById('operation-date')?.value;
    const schedInput = document.getElementById('op-scheduled-at');
    if (schedInput && dateVal && !schedInput.value) {
      schedInput.value = `${dateVal}T10:00`;
    }
    if (modal) {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }
  }

  function closeOperationModal() {
    const modal = document.getElementById('operationModal');
    if (modal) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  }

  async function submitOperationBooking(event) {
    event.preventDefault();
    const form = event.target;
    const errorBox = document.getElementById('op-error');
    const submitBtn = document.getElementById('btn-submit-op');
    submitBtn.disabled = true;
    errorBox.classList.add('hidden');

    const formData = new FormData(form);
    const scheduledVal = formData.get('scheduled_at');
    const bookedDate = scheduledVal ? scheduledVal.split('T')[0] : null;

    try {
      const response = await fetch('/operations', {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: formData
      });
      const data = await response.json();

      if (response.ok && data.success) {
        closeOperationModal();
        form.reset();
        if (bookedDate && document.getElementById('operation-date')) {
          document.getElementById('operation-date').value = bookedDate;
        }
        await fetchLiveMetrics();
      } else {
        errorBox.textContent = data.message || Object.values(data.errors || {}).flat().join(', ') || 'Failed to schedule operation.';
        errorBox.classList.remove('hidden');
      }
    } catch (err) {
      errorBox.textContent = 'Server communication error.';
      errorBox.classList.remove('hidden');
    } finally {
      submitBtn.disabled = false;
    }
  }

  async function updateOperationStatus(id, action) {
    try {
      const response = await fetch(`/operations/${id}/${action}`, {
        method: 'PATCH',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({})
      });
      if (response.ok) {
        await fetchLiveMetrics();
      }
    } catch (err) {
      console.error(err);
    }
  }
  @endif

  function renderOperationsTable(rows) {
    const tbody = document.getElementById('operations-table-body');
    if (!tbody) return;

    if (!rows || rows.length === 0) {
      tbody.innerHTML = `<tr><td colspan="${canManageOperations ? 7 : 6}" class="py-10 text-center text-[#6E716A]">No surgical operations scheduled for this date.</td></tr>`;
      return;
    }

    tbody.innerHTML = rows.map((op) => {
      let badge = 'bg-[#F3F1EA] text-[#1C1C1B] border-[#E2DFD5]';
      if (op.status === 'in_progress') badge = 'bg-[#EEF2EC] text-[#14241E] border-[#D4DDD0]';
      else if (op.status === 'completed') badge = 'bg-[#EBF5FB] text-[#1B4F72] border-[#BFDBFE]';
      else if (op.status === 'cancelled') badge = 'bg-[#F9EAEA] text-[#8B2626] border-[#EFC7C7]';

      const typeBadge = op.type === 'emergency' ? 'bg-[#F9EAEA] text-[#8B2626]' : 'bg-[#F3F1EA] text-[#1C1C1B]';

      let actionsCell = '';
      @if($canManageOperations)
      let btns = '';
      if (op.status === 'scheduled' || op.status === 'waiting') {
        btns += `<button type="button" onclick="updateOperationStatus(${op.id}, 'start')" class="px-2.5 py-1 rounded bg-[#14241E] text-white text-[11px] font-semibold hover:bg-[#1E352C] transition">Start OR</button>`;
      }
      if (op.status === 'in_progress') {
        btns += `<button type="button" onclick="updateOperationStatus(${op.id}, 'complete')" class="px-2.5 py-1 rounded bg-emerald-700 text-white text-[11px] font-semibold hover:bg-emerald-800 transition">Complete</button>`;
      }
      if (op.status !== 'completed' && op.status !== 'cancelled') {
        btns += `<button type="button" onclick="updateOperationStatus(${op.id}, 'cancel')" class="px-2.5 py-1 rounded bg-[#F9EAEA] text-[#8B2626] border border-[#EFC7C7] text-[11px] font-semibold hover:bg-[#F3D5D5] transition">Cancel</button>`;
      }
      actionsCell = `<td class="py-3.5 px-5 text-right"><div class="inline-flex items-center gap-1.5">${btns}</div></td>`;
      @endif

      return `
        <tr class="hover:bg-[#FAF9F5] transition">
          <td class="py-3.5 px-5 font-mono font-bold text-[#14241E]">#${escapeHtml(op.queue_number)}</td>
          <td class="py-3.5 px-5 font-bold text-[#1C1C1B]">${escapeHtml(op.patient_name)}</td>
          <td class="py-3.5 px-5 capitalize"><span class="px-2 py-0.5 rounded text-[11px] font-semibold ${typeBadge}">${escapeHtml(op.type)}</span></td>
          <td class="py-3.5 px-5">
            <p class="font-semibold text-[#1C1C1B]">${escapeHtml(op.scheduled_time)}</p>
            <p class="text-[11px] text-[#6E716A]">${op.duration_minutes || 60} mins</p>
          </td>
          <td class="py-3.5 px-5">
            <p class="font-semibold text-[#1C1C1B]">${escapeHtml(op.doctor_name)}</p>
            <p class="text-[11px] text-[#6E716A]">${escapeHtml(op.theatre)}</p>
          </td>
          <td class="py-3.5 px-5">
            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border capitalize ${badge}">
              ${escapeHtml(op.status.replace('_', ' '))}
            </span>
          </td>
          ${actionsCell}
        </tr>
      `;
    }).join('');
  }

  async function fetchLiveMetrics() {
    const dateInput = document.getElementById('operation-date');
    const selectedDate = dateInput ? dateInput.value : '';

    try {
      const url = new URL('{{ route("operations.index") }}', window.location.origin);
      url.searchParams.set('feed', '1');
      if (selectedDate) {
        url.searchParams.set('date', selectedDate);
      }

      const response = await fetch(url.toString(), {
        headers: { 'Accept': 'application/json' }
      });

      if (!response.ok) return;
      const data = await response.json();

      if (data.success && data.metrics) {
        const m = data.metrics;

        // 1. Caseload
        const caseloadEl = document.getElementById('kpi-caseload-total');
        if (caseloadEl) {
          caseloadEl.innerHTML = `${m.caseload.total} <span class="text-sm font-sans font-medium text-[#6E716A]">Cases</span>`;
        }
        const emergencyEl = document.getElementById('kpi-caseload-emergency');
        if (emergencyEl) {
          emergencyEl.textContent = `🚨 ${m.caseload.emergency} Emergency`;
        }
        const electiveEl = document.getElementById('kpi-caseload-elective');
        if (electiveEl) {
          electiveEl.textContent = `(${m.caseload.elective} Elective)`;
        }

        // 2. Completed
        const completedEl = document.getElementById('kpi-completed-count');
        if (completedEl) {
          completedEl.innerHTML = `${m.completed.completed} <span class="text-sm font-sans font-medium text-[#6E716A]">Done</span>`;
        }
        const activeEl = document.getElementById('kpi-active-count');
        if (activeEl) {
          activeEl.textContent = `🔵 ${m.completed.active} Active in OR`;
        }
        const pendingEl = document.getElementById('kpi-pending-count');
        if (pendingEl) {
          pendingEl.textContent = `⏳ ${m.completed.pending} Pending`;
        }

        // 3. Cancelled
        const cancelledEl = document.getElementById('kpi-cancelled-count');
        if (cancelledEl) {
          cancelledEl.innerHTML = `${m.cancelled.cancelled} <span class="text-sm font-sans font-medium text-[#6E716A]">Cancelled</span>`;
        }
        const auditEl = document.getElementById('kpi-audit-status');
        if (auditEl) {
          auditEl.textContent = `🛡️ ${m.cancelled.audit_status}`;
        }

        // 4. Theatre Utilization
        const utilEl = document.getElementById('kpi-utilization-rate');
        if (utilEl) {
          utilEl.textContent = `${m.theatre_utilization.rate}%`;
        }
        const progressEl = document.getElementById('kpi-progress-fill');
        if (progressEl) {
          progressEl.style.width = `${Math.min(100, m.theatre_utilization.rate)}%`;
        }
        const durationEl = document.getElementById('kpi-avg-duration');
        if (durationEl) {
          durationEl.textContent = `⏱️ ${m.theatre_utilization.avg_duration_minutes} min avg duration`;
        }
        const theatresEl = document.getElementById('kpi-theatres-count');
        if (theatresEl) {
          theatresEl.textContent = `${m.theatre_utilization.active_theatres} Active ORs`;
        }

        if (data.operations) {
          renderOperationsTable(data.operations);
        }
      }
    } catch (err) {
      console.warn('Live metrics auto-sync paused.');
    }
  }

  // Auto-poll every 6 seconds without page reload
  setInterval(fetchLiveMetrics, 6000);
</script>
@endsection
