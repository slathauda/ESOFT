@props(['preset' => 'today', 'startDate' => null, 'endDate' => null])

<div x-data="dateRangeFilter('{{ $preset }}', '{{ $startDate ?? now()->format('Y-m-d') }}', '{{ $endDate ?? now()->format('Y-m-d') }}')"
     x-init="init()"
     class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5 mb-4 sm:mb-5">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-3 sm:mb-4">
        <h3 class="text-sm sm:text-base font-semibold text-gray-800">Date Range</h3>
        <p class="text-xs sm:text-sm text-gray-500">
            Showing:
            <span class="font-semibold text-gray-700" x-text="displayLabel"></span>
        </p>
    </div>

    <!-- Preset Buttons -->
    <div class="flex flex-wrap gap-1.5 sm:gap-2 mb-3 sm:mb-4">
        <button type="button"
                @click="selectPreset('today')"
                :class="preset === 'today' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
            Today
        </button>
        <button type="button"
                @click="selectPreset('week')"
                :class="preset === 'week' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
            This Week
        </button>
        <button type="button"
                @click="selectPreset('month')"
                :class="preset === 'month' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
            This Month
        </button>
        <button type="button"
                @click="selectPreset('custom')"
                :class="preset === 'custom' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors">
            Custom Range
        </button>
    </div>

    <!-- Custom Date Inputs -->
    <div x-show="preset === 'custom'"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4"
         style="display:none;">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">From</label>
            <input type="date"
                   x-model="startDate"
                   class="w-full border border-gray-300 rounded-lg py-2 sm:py-2.5 px-3 text-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">To</label>
            <input type="date"
                   x-model="endDate"
                   class="w-full border border-gray-300 rounded-lg py-2 sm:py-2.5 px-3 text-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
    </div>

    <!-- Hidden fields: always in DOM, but only used for non-custom presets -->
    <input type="hidden" name="preset" x-model="preset">
    <input type="hidden" name="start_date" x-model="startDate">
    <input type="hidden" name="end_date" x-model="endDate">

    <!-- Apply button (for custom only — presets auto-submit) -->
    <div x-show="preset === 'custom'" style="display:none;">
        <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-6 rounded-lg text-sm transition-colors">
            Apply Filter
        </button>
    </div>
</div>

<script>
function dateRangeFilter(initialPreset, initialStart, initialEnd) {
    return {
        preset: initialPreset || 'today',
        startDate: initialStart,
        endDate: initialEnd,
        displayLabel: '',

        init() {
            if (this.preset !== 'custom') {
                this.calculatePresetDates();
            }
            this.updateDisplayLabel();
        },

        selectPreset(p) {
            this.preset = p;
            this.calculatePresetDates(p);
            this.updateDisplayLabel();
            if (p !== 'custom') {
                const form = this.$el.closest('form');
                if (!form) return;

                const action = form.getAttribute('action') || window.location.pathname;
                const params = new URLSearchParams(new FormData(form));
                params.set('preset', p);
                params.set('start_date', this.startDate);
                params.set('end_date', this.endDate);

                window.location.href = `${action}?${params.toString()}`;
            }
        },

        calculatePresetDates(preset = null) {
            const p = preset || this.preset;
            const today = new Date();

            if (p === 'today') {
                this.startDate = this.endDate = this.formatDate(today);

            } else if (p === 'week') {
                const day = today.getDay(); // 0=Sun
                const diffToMon = (day === 0) ? -6 : 1 - day;
                const mon = new Date(today);
                mon.setDate(today.getDate() + diffToMon);
                const sun = new Date(mon);
                sun.setDate(mon.getDate() + 6);
                this.startDate = this.formatDate(mon);
                this.endDate = this.formatDate(sun);

            } else if (p === 'month') {
                const first = new Date(today.getFullYear(), today.getMonth(), 1);
                const last = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                this.startDate = this.formatDate(first);
                this.endDate = this.formatDate(last);
            }
        },

        updateDisplayLabel() {
            if (this.preset === 'today') {
                this.displayLabel = 'Today (' + this.formatReadable(new Date()) + ')';
            } else if (this.preset === 'week') {
                this.displayLabel = this.startDate + ' – ' + this.endDate;
            } else if (this.preset === 'month') {
                const today = new Date();
                this.displayLabel = today.toLocaleString('default', { month: 'long', year: 'numeric' });
            } else {
                this.displayLabel = (this.startDate || '—') + ' – ' + (this.endDate || '—');
            }
        },

        formatDate(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },

        formatReadable(date) {
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }
    };
}
</script>
