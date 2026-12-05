@extends('layouts.app')

@section('title', 'QMS — Operational Analytics')
@section('header_title', 'Operational Analytics')

@section('header_badge')
  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
    Last {{ $days }} Days
  </span>
@endsection

@section('header_actions')
  <div class="flex items-center gap-1.5 bg-[#F9F8F4] p-1 rounded-lg border border-[#E6E4DD] text-xs font-semibold">
    @foreach([7, 14, 30] as $range)
      <a
        href="{{ route('analytics.index', ['days' => $range]) }}"
        class="px-3 py-1 rounded-md transition {{ $days === $range ? 'bg-[#14241E] text-white' : 'text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
      >
        {{ $range }}d
      </a>
    @endforeach
  </div>
@endsection

@section('content')
  <!-- HEADER BANNER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Trends &amp; Utilization</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">Clinic Analytics</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        Visit velocity, appointment outcomes, peak booking slots, and provider distribution
      </p>
    </div>

    <div class="flex items-center gap-2 text-xs">
      <a
        href="{{ route('reports.index') }}"
        class="px-3.5 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] font-semibold text-[#1C1C1B] hover:bg-[#F3F1EA] transition"
      >
        Open Reports →
      </a>
    </div>
  </div>

  <!-- TOP METRIC CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Visits ({{ $days }}d)</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Avg {{ $avgDailyVisits }}/day</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $totalVisits }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Peak day: {{ $peakDayLabel }} ({{ $peakDayCount }} visits)</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Completion Rate</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Outcomes</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $completionRate }}%</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $completedCount }} completed · {{ $cancellationRate }}% cancelled</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Active Queue</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Pipeline</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $pendingCount }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $noShowCount }} no-shows in window</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Ward &amp; Registry</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Capacity</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $occupiedBeds }}/{{ $totalBeds }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">{{ $totalPatients }} total registered patients</p>
    </div>
  </div>

  <!-- MAIN ANALYTICS GRID -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Left 2 Columns: Daily Trend + Hourly Distribution -->
    <div class="lg:col-span-2 space-y-6">
      <!-- Daily Visit Trend -->
      <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
        <div class="flex items-center justify-between border-b border-[#E6E4DD] pb-3">
          <div>
            <h3 class="text-sm font-bold text-[#1C1C1B]">Daily Appointment Trend</h3>
            <p class="text-[11px] text-[#6E716A]">Volume across the last {{ $days }} days</p>
          </div>
          <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#F3F1EA] text-[#1C1C1B]">
            {{ $totalVisits }} Total
          </span>
        </div>

        <div class="pt-2">
          <div class="h-44 flex items-end gap-1.5 px-1">
            @foreach($dailySeries as $point)
              @php
                $heightPct = $point['count'] > 0 ? max(10, round(($point['count'] / $maxDailyCount) * 100)) : 4;
              @endphp
              <div class="flex-1 flex flex-col items-center justify-end h-full min-w-0 group" title="{{ $point['full_label'] }}: {{ $point['count'] }} visits">
                <span class="text-[10px] font-semibold text-[#1C1C1B] mb-1 {{ $point['count'] === 0 ? 'text-[#A3A89E]' : '' }}">
                  {{ $point['count'] }}
                </span>
                <div
                  class="w-full rounded-t transition {{ $point['count'] > 0 ? 'bg-[#14241E] group-hover:bg-[#2A4239]' : 'bg-[#ECEAE2]' }}"
                  style="height: {{ $heightPct }}%;"
                ></div>
              </div>
            @endforeach
          </div>

          <div class="flex items-center gap-1.5 px-1 mt-2 border-t border-[#F0EFEA] pt-1.5">
            @foreach($dailySeries as $point)
              <div class="flex-1 text-center text-[10px] text-[#6E716A] truncate">
                {{ $point['label'] }}
              </div>
            @endforeach
          </div>
        </div>
      </div>

      <!-- Hourly Slot Distribution -->
      <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
        <div class="flex items-center justify-between border-b border-[#E6E4DD] pb-3">
          <div>
            <h3 class="text-sm font-bold text-[#1C1C1B]">Hourly Booking Distribution</h3>
            <p class="text-[11px] text-[#6E716A]">Clinic appointment density by hour of day</p>
          </div>
        </div>

        <div class="h-36 flex items-end gap-2 px-1 pt-2">
          @foreach($hourlySeries as $slot)
            @php
              $slotPct = $slot['count'] > 0 ? max(12, round(($slot['count'] / $maxHourlyCount) * 100)) : 5;
            @endphp
            <div class="flex-1 flex flex-col items-center justify-end h-full min-w-0" title="{{ $slot['label'] }}: {{ $slot['count'] }} appointments">
              <span class="text-[10px] font-semibold text-[#1C1C1B] mb-1 {{ $slot['count'] === 0 ? 'text-[#A3A89E]' : '' }}">
                {{ $slot['count'] }}
              </span>
              <div
                class="w-full rounded-t {{ $slot['count'] > 0 ? 'bg-[#C53030]' : 'bg-[#ECEAE2]' }}"
                style="height: {{ $slotPct }}%;"
              ></div>
              <span class="text-[10px] text-[#6E716A] mt-1.5 truncate w-full text-center">{{ $slot['label'] }}</span>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <!-- Right Column: Status Breakdown + Top Doctors -->
    <div class="space-y-6">
      <!-- Status Distribution -->
      <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
        <div class="border-b border-[#E6E4DD] pb-3">
          <h3 class="text-sm font-bold text-[#1C1C1B]">Status Breakdown</h3>
          <p class="text-[11px] text-[#6E716A]">Share of appointments in window</p>
        </div>

        <div class="space-y-3.5 text-xs">
          @foreach($statusBreakdown as $item)
            <div class="space-y-1">
              <div class="flex items-center justify-between">
                <span class="font-medium text-[#1C1C1B]">{{ $item['label'] }}</span>
                <span class="font-semibold text-[#1C1C1B]">{{ $item['count'] }} <span class="text-[#6E716A]">({{ $item['pct'] }}%)</span></span>
              </div>
              <div class="h-1.5 w-full rounded-full bg-[#EFECE4] overflow-hidden">
                <div class="h-full rounded-full {{ $item['bar_class'] }}" style="width: {{ $item['pct'] }}%;"></div>
              </div>
            </div>
          @endforeach
        </div>
      </div>

      <!-- Top Physicians -->
      <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
        <div class="border-b border-[#E6E4DD] pb-3">
          <h3 class="text-sm font-bold text-[#1C1C1B]">Top Physicians by Visits</h3>
          <p class="text-[11px] text-[#6E716A]">Highest volume in selected period</p>
        </div>

        <div class="space-y-3 text-xs">
          @forelse($topDoctors as $doc)
            @php
              $docWidth = $doc['total'] > 0 ? max(8, round(($doc['total'] / $maxDoctorVisits) * 100)) : 0;
            @endphp
            <div class="space-y-1">
              <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-[#1C1C1B] truncate">{{ $doc['name'] }}</span>
                <span class="text-[11px] font-bold text-[#14241E] shrink-0">{{ $doc['total'] }}</span>
              </div>
              <div class="h-1.5 w-full rounded-full bg-[#EFECE4] overflow-hidden">
                <div class="h-full rounded-full bg-[#14241E]" style="width: {{ $docWidth }}%;"></div>
              </div>
              <p class="text-[10px] text-[#6E716A]">{{ $doc['specialty'] }} · {{ $doc['completed'] }} completed</p>
            </div>
          @empty
            <p class="text-[11px] text-[#6E716A] text-center py-3">No doctor visit data available.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
