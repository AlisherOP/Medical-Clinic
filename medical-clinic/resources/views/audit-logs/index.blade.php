@extends('layouts.app')

@section('title', 'QMS — System Audit Logs')
@section('header_title', 'System Audit Logs')

@section('header_badge')
  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
    <span class="w-1.5 h-1.5 rounded-full bg-[#2E6F56]"></span>
    {{ $counts['all'] }} Recorded Events
  </span>
@endsection

@section('header_actions')
  <a
    href="{{ route('audit-logs.index') }}"
    class="px-4 py-2 rounded-lg bg-white border border-[#DCD9CE] text-sm font-semibold text-[#1C1C1B] hover:bg-[#F9F8F4] transition"
  >
    Refresh Feed
  </a>
@endsection

@section('content')
  <!-- HEADER BANNER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4 shadow-2xs">
    <div>
      <p class="text-xs font-bold tracking-widest uppercase text-[#2E6F56] mb-1">Compliance &amp; Traceability</p>
      <h2 class="text-3xl font-bold tracking-tight text-[#14241E]">Audit &amp; Activity Logs</h2>
      <p class="text-sm text-[#5C615B] mt-1">
        Chronological trail of appointment updates, account registrations, ward assignments, and billing activity
      </p>
    </div>

    <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-center gap-2.5 text-sm">
      <input type="hidden" name="category" value="{{ $category }}">
      <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Search ID, actor, patient..."
        class="w-64 px-3.5 py-2.5 rounded-lg bg-[#F9F8F4] border border-[#DCD9CE] text-[#1C1C1B] font-medium outline-none focus:border-[#14241E] transition"
      >
      <button
        type="submit"
        class="px-5 py-2.5 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition cursor-pointer"
      >
        Filter
      </button>
    </form>
  </div>

  <!-- 4 SUMMARY METRIC CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Total Trail Entries</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Archive</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['all'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">{{ $todayCount }} events recorded today</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Appointment Events</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Queue</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['appointments'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Bookings, check-ins &amp; status changes</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Account &amp; Role Logs</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Registry</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['users'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Staff &amp; patient account activity</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Ward &amp; Billing Logs</span>
        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-[#EEF2EC] text-[#14241E] shrink-0">Operations</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['beds'] + $counts['billing'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">{{ $counts['beds'] }} ward · {{ $counts['billing'] }} billing</p>
    </div>
  </div>

  <!-- FILTER TABS + AUDIT LOG TABLE -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] space-y-4 shadow-2xs">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E4DD] pb-3.5">
      <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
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
            class="px-3.5 py-2 rounded-lg transition {{ $category === $key ? 'bg-[#14241E] text-white' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
          >
            {{ $label }}
          </a>
        @endforeach
      </div>

      @if($search !== '')
        <a href="{{ route('audit-logs.index', ['category' => $category]) }}" class="text-xs font-semibold text-[#5C615B] hover:text-[#14241E] transition">
          Clear search ×
        </a>
      @endif
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E6E4DD] text-xs font-bold uppercase tracking-wider text-[#5C615B]">
            <th class="py-3 pr-3">Event ID</th>
            <th class="py-3 px-3">Timestamp</th>
            <th class="py-3 px-3">Module</th>
            <th class="py-3 px-3">Action</th>
            <th class="py-3 px-3">Actor / Source</th>
            <th class="py-3 px-3">Details</th>
            <th class="py-3 pl-3 text-right">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#F0EFEA]">
          @forelse($filteredEvents as $event)
            <tr class="hover:bg-[#F9F8F4] transition">
              <td class="py-3.5 pr-3 font-mono text-xs font-bold text-[#14241E] whitespace-nowrap">
                {{ $event['id'] }}
              </td>
              <td class="py-3.5 px-3 text-[#5C615B] whitespace-nowrap">
                {{ $event['timestamp']->format('M d, Y H:i') }}
              </td>
              <td class="py-3.5 px-3 whitespace-nowrap">
                <span class="px-2.5 py-1 rounded-md bg-[#F3F1EA] text-xs font-semibold text-[#1C1C1B]">
                  {{ $event['category_label'] }}
                </span>
              </td>
              <td class="py-3.5 px-3 font-semibold text-[#1C1C1B] whitespace-nowrap">
                {{ $event['action'] }}
              </td>
              <td class="py-3.5 px-3 font-medium text-[#1C1C1B] whitespace-nowrap">
                {{ $event['actor'] }}
              </td>
              <td class="py-3.5 px-3 text-[#5C615B]">
                {{ $event['details'] }}
              </td>
              <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $event['badge_class'] }}">
                  {{ $event['status'] }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="py-8 text-center text-sm text-[#5C615B]">
                No audit events match the current filter.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
