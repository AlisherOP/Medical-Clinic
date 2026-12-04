@extends('layouts.app')

@section('title', 'QMS — Clinical Services')
@section('header_title', 'Clinical Services')

@section('header_badge')
  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#EEF2EC] text-[#14241E] border border-[#D4DDD0]">
    {{ $counts['all'] }} Catalog Items
  </span>
@endsection

@section('header_actions')
  <a
    href="{{ route('appointments.index') }}"
    class="px-3.5 py-1.5 rounded-lg bg-[#14241E] text-white text-xs font-semibold hover:bg-[#1E352C] transition"
  >
    Book Appointment
  </a>
@endsection

@section('content')
  <!-- HEADER BANNER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4">
    <div>
      <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A] mb-1">Care Directory</p>
      <h2 class="text-3xl font-bold text-[#1C1C1B]">Medical &amp; Clinical Services</h2>
      <p class="text-xs text-[#6E716A] mt-0.5">
        Departments, diagnostic panels, procedures, and pharmacy items available across operations
      </p>
    </div>

    <form method="GET" action="{{ route('services.index') }}" class="flex items-center gap-2 text-xs">
      <input type="hidden" name="category" value="{{ $category }}">
      <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Search service, code, unit..."
        class="w-60 px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
      >
      <button
        type="submit"
        class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition"
      >
        Search
      </button>
    </form>
  </div>

  <!-- 4 SUMMARY CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Departments</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Clinical</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['departments'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Active care units</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Diagnostics</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Lab</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['diagnostics'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Laboratory &amp; test panels</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Procedures</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Surgical</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['procedures'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Operations &amp; interventions</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD]">
      <div class="flex items-center justify-between mb-3">
        <span class="text-[11px] font-semibold text-[#6E716A]">Pharmacy</span>
        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF2EC] text-[#14241E]">Formulary</span>
      </div>
      <p class="text-3xl font-bold text-[#1C1C1B]">{{ $counts['pharmacy'] }}</p>
      <p class="text-[11px] text-[#6E716A] mt-1">Medication catalog entries</p>
    </div>
  </div>

  <!-- CATEGORY FILTER TABS + SERVICES TABLE -->
  <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E4DD] pb-3">
      <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
        @php
          $tabs = [
            'all' => 'All (' . $counts['all'] . ')',
            'departments' => 'Departments (' . $counts['departments'] . ')',
            'diagnostics' => 'Diagnostics (' . $counts['diagnostics'] . ')',
            'procedures' => 'Procedures (' . $counts['procedures'] . ')',
            'pharmacy' => 'Pharmacy (' . $counts['pharmacy'] . ')',
          ];
        @endphp
        @foreach($tabs as $key => $label)
          <a
            href="{{ route('services.index', array_filter(['category' => $key, 'q' => $search])) }}"
            class="px-3 py-1.5 rounded-lg transition {{ $category === $key ? 'bg-[#14241E] text-white' : 'bg-[#F9F8F4] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
          >
            {{ $label }}
          </a>
        @endforeach
      </div>

      @if($search !== '')
        <a href="{{ route('services.index', ['category' => $category]) }}" class="text-[11px] font-semibold text-[#6E716A] hover:text-[#1C1C1B]">
          Clear search ×
        </a>
      @endif
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="border-b border-[#E6E4DD] text-[11px] uppercase tracking-wider text-[#6E716A]">
            <th class="py-2.5 pr-3">Code</th>
            <th class="py-2.5 px-3">Service Name</th>
            <th class="py-2.5 px-3">Category</th>
            <th class="py-2.5 px-3">Details</th>
            <th class="py-2.5 px-3">Rate / Tariff</th>
            <th class="py-2.5 pl-3 text-right">Availability</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#F0EFEA]">
          @forelse($filteredItems as $item)
            <tr class="hover:bg-[#F9F8F4]">
              <td class="py-3 pr-3 font-mono text-[11px] font-semibold text-[#14241E] whitespace-nowrap">
                {{ $item['code'] }}
              </td>
              <td class="py-3 px-3 font-semibold text-[#1C1C1B]">
                {{ $item['name'] }}
              </td>
              <td class="py-3 px-3 whitespace-nowrap">
                <span class="px-2 py-0.5 rounded bg-[#F3F1EA] text-[11px] font-medium text-[#1C1C1B]">
                  {{ $item['category_label'] }}
                </span>
              </td>
              <td class="py-3 px-3 text-[#6E716A]">
                {{ $item['description'] }}
              </td>
              <td class="py-3 px-3 font-semibold text-[#1C1C1B] whitespace-nowrap">
                {{ $item['rate'] }}
              </td>
              <td class="py-3 pl-3 text-right whitespace-nowrap">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $item['badge_class'] }}">
                  {{ $item['status'] }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-8 text-center text-[11px] text-[#6E716A]">
                No clinical services match your current filter.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
