@extends('layouts.app')

@section('title', 'QMS — Clinical Services')
@section('header_title', 'Clinical Services')

@section('header_actions')
  <a
    href="{{ route('appointments.index') }}"
    class="px-4 py-2 rounded-lg bg-[#14241E] text-white text-sm font-semibold hover:bg-[#1E352C] transition"
  >
    Book Appointment
  </a>
@endsection

@section('content')
  <!-- HEADER BANNER -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] flex flex-wrap items-center justify-between gap-4 shadow-2xs">
    <div>
      <p class="text-xs font-bold tracking-widest uppercase text-[#2E6F56] mb-1">Care Directory</p>
      <h2 class="text-3xl font-bold tracking-tight text-[#14241E]">Medical &amp; Clinical Services</h2>
      <p class="text-sm text-[#5C615B] mt-1">
        Departments, diagnostic panels, procedures, and pharmacy items available across operations
      </p>
    </div>

    <form method="GET" action="{{ route('services.index') }}" class="flex flex-wrap items-center gap-2.5 text-sm">
      <input type="hidden" name="category" value="{{ $category }}">
      <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Search service, code, unit..."
        class="w-64 px-3.5 py-2.5 rounded-lg bg-[#F9F8F4] border border-[#DCD9CE] text-[#1C1C1B] font-medium outline-none focus:border-[#14241E] transition"
      >
      <button
        type="submit"
        class="px-5 py-2.5 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C] transition cursor-pointer"
      >
        Search
      </button>
    </form>
  </div>

  <!-- 4 SUMMARY CARDS -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Departments</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['departments'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Active care units</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Diagnostics</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['diagnostics'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Laboratory &amp; test panels</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Procedures</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['procedures'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Operations &amp; interventions</p>
    </div>

    <div class="bg-white p-5 rounded-xl border border-[#E6E4DD] shadow-2xs">
      <div class="flex items-center justify-between mb-3">
        <span class="text-sm font-semibold text-[#3A3E3A]">Pharmacy</span>
      </div>
      <p class="text-4xl font-bold tracking-tight text-[#14241E]">{{ $counts['pharmacy'] }}</p>
      <p class="text-xs text-[#5C615B] mt-1.5">Medication catalog entries</p>
    </div>
  </div>

  <!-- CATEGORY FILTER TABS + SERVICES TABLE -->
  <div class="bg-white p-6 rounded-xl border border-[#E6E4DD] space-y-4 shadow-2xs">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E4DD] pb-3.5">
      <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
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
            class="px-3.5 py-2 rounded-lg transition {{ $category === $key ? 'bg-[#14241E] text-white' : 'bg-[#F3F1EA] text-[#1C1C1B] hover:bg-[#E6E4DD]' }}"
          >
            {{ $label }}
          </a>
        @endforeach
      </div>

      @if($search !== '')
        <a href="{{ route('services.index', ['category' => $category]) }}" class="text-xs font-semibold text-[#5C615B] hover:text-[#14241E] transition">
          Clear search ×
        </a>
      @endif
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E6E4DD] text-xs font-bold uppercase tracking-wider text-[#5C615B]">
            <th class="py-3 pr-3">Code</th>
            <th class="py-3 px-3">Service Name</th>
            <th class="py-3 px-3">Category</th>
            <th class="py-3 px-3">Details</th>
            <th class="py-3 px-3">Rate / Tariff</th>
            <th class="py-3 pl-3 text-right">Availability</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#F0EFEA]">
          @forelse($filteredItems as $item)
            <tr class="hover:bg-[#F9F8F4] transition">
              <td class="py-3.5 pr-3 font-mono text-xs font-bold text-[#14241E] whitespace-nowrap">
                {{ $item['code'] }}
              </td>
              <td class="py-3.5 px-3 font-semibold text-[#1C1C1B]">
                {{ $item['name'] }}
              </td>
              <td class="py-3.5 px-3 whitespace-nowrap">
                <span class="px-2.5 py-1 rounded-md bg-[#F3F1EA] text-xs font-semibold text-[#1C1C1B]">
                  {{ $item['category_label'] }}
                </span>
              </td>
              <td class="py-3.5 px-3 text-[#5C615B]">
                {{ $item['description'] }}
              </td>
              <td class="py-3.5 px-3 font-semibold text-[#14241E] whitespace-nowrap">
                {{ $item['rate'] }}
              </td>
              <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $item['badge_class'] }}">
                  {{ $item['status'] }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-8 text-center text-sm text-[#5C615B]">
                No clinical services match your current filter.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
