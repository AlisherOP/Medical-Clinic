<div
  id="qms-maintenance-modal"
  class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4"
>
  <div class="bg-white w-full max-w-md rounded-xl border border-[#E6E4DD] p-6 space-y-4 shadow-xl">
    <div class="flex items-center justify-between border-b border-[#E6E4DD] pb-3">
      <div>
        <p class="text-[10px] font-bold tracking-widest uppercase text-[#6E716A]">System Operations</p>
        <h3 class="text-lg font-bold text-[#1C1C1B]">Schedule Maintenance Banner</h3>
      </div>
      <button
        type="button"
        onclick="document.getElementById('qms-maintenance-modal').classList.add('hidden')"
        class="text-[#6E716A] hover:text-[#1C1C1B] text-sm font-bold px-2 py-1"
      >
        ✕
      </button>
    </div>

    <form method="POST" action="{{ route('maintenance-notice.store') }}" class="space-y-3.5 text-xs">
      @csrf
      <div>
        <label class="block font-semibold text-[#1C1C1B] mb-1">Maintenance Start Date &amp; Time</label>
        <input
          type="datetime-local"
          name="starts_at"
          required
          value="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}"
          class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
        >
      </div>

      <div>
        <label class="block font-semibold text-[#1C1C1B] mb-1">Estimated Duration (minutes)</label>
        <input
          type="number"
          name="duration_minutes"
          min="5"
          max="1440"
          value="30"
          class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
        >
      </div>

      <div>
        <label class="block font-semibold text-[#1C1C1B] mb-1">Banner Message</label>
        <input
          type="text"
          name="message"
          maxlength="220"
          placeholder="Scheduled system maintenance & updates will begin soon. Please save your work."
          class="w-full px-3 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] text-[#1C1C1B] outline-none focus:border-[#14241E]"
        >
      </div>

      <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6E4DD]">
        <button
          type="button"
          onclick="document.getElementById('qms-maintenance-modal').classList.add('hidden')"
          class="px-3.5 py-2 rounded-lg bg-[#F9F8F4] border border-[#E6E4DD] font-semibold text-[#1C1C1B] hover:bg-[#EFECE4]"
        >
          Cancel
        </button>
        <button
          type="submit"
          class="px-4 py-2 rounded-lg bg-[#14241E] text-white font-semibold hover:bg-[#1E352C]"
        >
          Activate Banner
        </button>
      </div>
    </form>
  </div>
</div>
