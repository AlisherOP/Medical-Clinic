@extends('layouts.app')

@section('title', 'QMS — System Audit Logs')
@section('header_title', 'System Audit Logs')

@section('header_badge')
  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
    <span class="w-1.5 h-1.5 rounded-full bg-[#2E7D32]"></span>
    {{ $counts['all'] }} Recorded Events
  </span>
@endsection

@section('header_actions')
  <a
    href="{{ route('audit-logs.index') }}"
    class="px-3.5 py-1.5 rounded-lg bg-white border border-[#E6E4DD] text-xs font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
  >
    Refresh Feed
  </a>
@endsection

@section('content')
  <!-- HEADER BANNER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Compliance &amp; Traceability</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">Audit &amp; Activity Logs</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        Chronological trail of appointment updates, account registrations, ward assignments, and billing activity
      </p>
    </div>

    <form method="GET" action="{{ route('audit-logs.index') }}" class="flex items-center gap-2 text-xs">
      <input type="hidden" name="category" value="{{ $category }}">
      <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Search ID, actor, patient..."
        class="w-60 px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
      >
      <button
        type="submit"
        class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
      >
        Filter
      </button>
    </form>
  </div>

  <!-- 4 SUMMARY METRIC CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Total Trail Entries</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Archive</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['all'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $todayCount }} events recorded today</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Appointment Events</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Queue</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['appointments'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Bookings, check-ins &amp; status changes</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Account &amp; Role Logs</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Registry</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['users'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Staff &amp; patient account activity</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Ward &amp; Billing Logs</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Operations</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['beds'] + $counts['billing'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $counts['beds'] }} ward · {{ $counts['billing'] }} billing</p>
    </div>
  </div>

  <!-- FILTER TABS + AUDIT LOG TABLE -->
  <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E4DD] pb-3">
      <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
        @php
          $tabs = [
            'all' => 'All Events (' . $counts['all'] . ')',
            'appointments' => 'Appointments (' . $counts['appointments'] . ')',
            'users' => 'Users & Access (' . $counts['users'] . ')',
            'beds' => 'Ward & Beds (' . $counts['beds'] . ')',
            'billing' => 'Billing (' . $counts['billing'] . ')',
          ];
        @endphp
        @foreach($tabs as $key => $label)
          <a
            href="{{ route('audit-logs.index', array_filter(['category' => $key, 'q' => $search])) }}"
            class="px-3 py-1.5 rounded-lg transition {{ $category === $key ? 'bg-[#14241E] text-white' : 'bg-[#F9F8F4] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
          >
            {{ $label }}
          </a>
        @endforeach
      </div>

      @if($search !== '')
        <a href="{{ route('audit-logs.index', ['category' => $category]) }}" class="text-[11px] font-semibold text-[#6E716A] hover:text-[#1C1C1B]">
          Clear search ×
        </a>
      @endif
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="border-b border-[#E6E4DD] text-[11px] uppercase tracking-wider text-[#6E716A]">
            <th class="py-2.5 pr-3">Event ID</th>
            <th class="py-2.5 px-3">Timestamp</th>
            <th class="py-2.5 px-3">Module</th>
            <th class="py-2.5 px-3">Action</th>
            <th class="py-2.5 px-3">Actor / Source</th>
            <th class="py-2.5 px-3">Details</th>
            <th class="py-2.5 pl-3 text-right">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#F0EFEA]">
          @forelse($filteredEvents as $event)
            <tr class="hover:bg-[#F9F8F4]">
              <td class="py-3 pr-3 font-mono text-[11px] font-semibold text-[#14241E] whitespace-nowrap">
                {{ $event['id'] }}
              </td>
              <td class="py-3 px-3 text-[#6E716A] whitespace-nowrap">
                {{ $event['timestamp']->format('M d, Y H:i') }}
              </td>
              <td class="py-3 px-3 whitespace-nowrap">
                <span class="px-2 py-0.5 rounded bg-[#F3F1EA] text-[11px] font-medium text-[#1C1C1B]">
                  {{ $event['category_label'] }}
                </span>
              </td>
              <td class="py-3 px-3 font-semibold text-[#1C1C1B] whitespace-nowrap">
                {{ $event['action'] }}
              </td>
              <td class="py-3 px-3 text-[#1C1C1B] whitespace-nowrap">
                {{ $event['actor'] }}
              </td>
              <td class="py-3 px-3 text-[#6E716A]">
                {{ $event['details'] }}
              </td>
              <td class="py-3 pl-3 text-right whitespace-nowrap">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $event['badge_class'] }}">
                  {{ $event['status'] }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="py-8 text-center text-[11px] text-[#6E716A]">
                No audit events match the current filter.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
