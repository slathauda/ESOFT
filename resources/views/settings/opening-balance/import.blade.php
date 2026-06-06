@extends('layouts.app')

@section('content')
<div
    class="max-w-4xl mx-auto w-full"
    x-data="openingBalanceImport('{{ $obJobId ?? '' }}', '{{ route('settings.opening-balance.import.progress', ':jobId') }}')"
    x-init="init()"
>

    {{-- Page header --}}
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Opening Balance Import</h1>
            <p class="text-sm text-gray-500 mt-1">Import existing stock quantities with cost and selling prices. No supplier payable is created.</p>
        </div>
        <a href="{{ route('settings.products.import') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            </svg>
            Product Import
        </a>
    </div>

    {{-- Flash / validation messages --}}
    @if(session('ob_upload_success'))
        <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg px-4 py-3 text-sm">
            {{ session('ob_upload_success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ── Info banner ─────────────────────────────────────────────────── --}}
    <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-4 py-3 text-sm flex items-start gap-2.5">
        <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>Products must already exist in the system before you can import their opening balances.
            If you haven't done so yet, <a href="{{ route('settings.products.import') }}" class="underline font-semibold">import your products first</a>.</span>
    </div>

    {{-- ── CARD: Instructions + Upload ──────────────────────────────────── --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">

        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-emerald-50 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-800">Import Opening Balances</h2>
                <p class="text-xs text-gray-500 mt-0.5">Creates a GRN and stock-in transactions. No supplier payable is recorded.</p>
            </div>
        </div>

        <div class="px-6 py-6 space-y-6">

            {{-- Step 1: Download template --}}
            <div class="flex items-start gap-4">
                <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center text-xs font-bold text-gray-500 shrink-0 mt-0.5">1</div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-800 mb-1">Download the template</p>
                    <p class="text-xs text-gray-500 mb-3">Use the official Opening Balance template to ensure columns are in the correct format.</p>
                    <a href="{{ route('settings.opening-balance.import.template') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition-colors">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Download Opening Balance Template (.xlsx)
                    </a>
                    <div class="mt-3 border border-gray-100 rounded-lg overflow-hidden">
                        <table class="w-full text-xs">
                            <thead class="bg-emerald-600 text-white">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Product Name *</th>
                                    <th class="px-3 py-2 text-left font-semibold">Category *</th>
                                    <th class="px-3 py-2 text-left font-semibold">Subcategory *</th>
                                    <th class="px-3 py-2 text-left font-semibold">Brand *</th>
                                    <th class="px-3 py-2 text-left font-semibold">Quantity *</th>
                                    <th class="px-3 py-2 text-left font-semibold">Cost Price *</th>
                                    <th class="px-3 py-2 text-left font-semibold">Selling Price *</th>
                                </tr>
                            </thead>
                            <tbody class="bg-gray-50">
                                <tr class="text-gray-400 italic">
                                    <td class="px-3 py-1.5">e.g. Galaxy S24</td>
                                    <td class="px-3 py-1.5">e.g. Electronics</td>
                                    <td class="px-3 py-1.5">e.g. Smartphones</td>
                                    <td class="px-3 py-1.5">e.g. Samsung</td>
                                    <td class="px-3 py-1.5">50</td>
                                    <td class="px-3 py-1.5">1500.00</td>
                                    <td class="px-3 py-1.5">2000.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">* All columns are required.</p>
                </div>
            </div>

            <div class="border-t border-gray-100"></div>

            {{-- Step 2: Select supplier + upload --}}
            <div class="flex items-start gap-4">
                <div class="w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center text-xs font-bold text-gray-500 shrink-0 mt-0.5">2</div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-800 mb-1">Select supplier and upload the filled spreadsheet</p>
                    <p class="text-xs text-gray-500 mb-3">A GRN will be created under the chosen supplier for record-keeping. Only .xlsx files are accepted (max 10 MB).</p>

                    <form
                        action="{{ route('settings.opening-balance.import.store') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        @submit="uploading = true"
                    >
                        @csrf

                        {{-- Supplier dropdown --}}
                        <div class="mb-4">
                            <label for="ob_supplier_id" class="block text-sm font-medium text-gray-700 mb-1">
                                Supplier <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="ob_supplier_id"
                                name="supplier_id"
                                required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('supplier_id') border-red-400 @enderror"
                            >
                                <option value="">Select supplier…</option>
                                @forelse($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->name }}
                                    </option>
                                @empty
                                    <option value="" disabled>No suppliers found</option>
                                @endforelse
                            </select>
                            @if($suppliers->isEmpty())
                                <p class="mt-1.5 text-xs text-amber-600">
                                    No suppliers found.
                                    <a href="{{ route('suppliers.create') }}" class="underline font-semibold">Add a supplier first</a>.
                                </p>
                            @endif
                        </div>

                        {{-- File drop area --}}
                        <label
                            for="ob_import_file"
                            class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer bg-gray-50 hover:bg-emerald-50 hover:border-emerald-300 transition-colors group"
                            :class="{ 'opacity-50 cursor-not-allowed': uploading }"
                            @dragover.prevent
                            @drop.prevent="handleDrop($event)"
                        >
                            <div class="flex flex-col items-center gap-2 text-center px-4" x-show="!selectedFileName">
                                <svg class="w-8 h-8 text-gray-400 group-hover:text-emerald-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                                <span class="text-sm text-gray-500"><span class="font-semibold text-emerald-600">Click to browse</span> or drag and drop</span>
                                <span class="text-xs text-gray-400">.xlsx only &mdash; max 10 MB</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5" x-show="selectedFileName" x-cloak>
                                <svg class="w-7 h-7 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <p class="text-sm font-semibold text-gray-700 truncate max-w-xs" x-text="selectedFileName"></p>
                                <p class="text-xs text-gray-400">Click to change file</p>
                            </div>
                            <input id="ob_import_file" name="file" type="file" accept=".xlsx,.xls" class="hidden" @change="onFileChange($event)">
                        </label>

                        <div class="mt-4 flex items-center gap-3">
                            <button
                                type="submit"
                                :disabled="!selectedFileName || uploading"
                                class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                            >
                                <svg x-show="uploading" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="uploading ? 'Uploading...' : 'Import Opening Balances'"></span>
                            </button>
                            <span x-show="!selectedFileName && !uploading" class="text-xs text-gray-400">Select a file to enable import</span>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    {{-- ── CARD: Progress / Results ──────────────────────────────────────── --}}
    <div x-show="obJobId" x-cloak class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

        {{-- Header --}}
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0"
                     :class="{
                        'bg-emerald-50': obStatus === 'processing' || obStatus === 'queued',
                        'bg-green-50':   obStatus === 'completed',
                        'bg-red-50':     obStatus === 'failed',
                        'bg-gray-50':    obStatus === 'not_found',
                     }">
                    <svg x-show="obStatus === 'processing' || obStatus === 'queued'" class="animate-spin w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <svg x-show="obStatus === 'completed'" class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <svg x-show="obStatus === 'failed'" class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800" x-text="statusLabel"></h2>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="statusSubLabel"></p>
                </div>
            </div>
            <span
                x-show="obStatus === 'processing' || obStatus === 'queued'"
                class="text-xs text-gray-400 font-medium tabular-nums"
                x-text="obTotal > 0 ? (obProcessed + ' / ' + obTotal) : (obStatus === 'queued' ? '0 / —' : 'Preparing…')"
            ></span>
        </div>

        <div class="px-6 py-5 space-y-4">

            {{-- Progress bar --}}
            <div x-show="obTotal > 0 || obStatus === 'processing' || obStatus === 'queued'">
                <div class="flex items-center justify-between text-xs text-gray-500 mb-1.5">
                    <span x-text="obTotal > 0 ? ('Processed ' + obProcessed + ' of ' + obTotal + ' rows') : (obProcessed > 0 ? ('Processed ' + obProcessed + ' rows') : 'Preparing import…')"></span>
                    <span x-show="obTotal > 0" x-text="obProgressPercent + '%'"></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
                    <div class="h-2.5 rounded-full transition-all duration-300"
                         :class="{ 'bg-emerald-500': obStatus==='processing'||obStatus==='queued', 'bg-green-500': obStatus==='completed', 'bg-red-400': obStatus==='failed' }"
                         :style="'width: ' + obProgressPercent + '%'"></div>
                </div>
                <p x-show="obTotal === 0 && (obStatus === 'queued' || obStatus === 'processing')" class="text-xs text-gray-400 mt-2">
                    Total row count will appear once the worker starts reading the spreadsheet.
                </p>
            </div>

            {{-- Stats --}}
            <div x-show="obTotal > 0 || obStatus === 'completed'" class="grid grid-cols-2 gap-3">
                <div class="bg-green-50 border border-green-100 rounded-lg px-4 py-3 text-center">
                    <p class="text-xl font-bold text-green-700" x-text="obInserted"></p>
                    <p class="text-xs text-green-600 mt-0.5">Rows Imported</p>
                </div>
                <div class="bg-red-50 border border-red-100 rounded-lg px-4 py-3 text-center">
                    <p class="text-xl font-bold text-red-600" x-text="obErrorCount"></p>
                    <p class="text-xs text-red-500 mt-0.5">Errors</p>
                </div>
            </div>

            {{-- Fail message --}}
            <div x-show="obStatus === 'failed' && obFailMessage" class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm" x-cloak>
                <p class="font-semibold mb-0.5">Import failed</p>
                <p x-text="obFailMessage" class="text-xs"></p>
            </div>

            {{-- Row errors --}}
            <div x-show="obRowErrors.length > 0" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Row errors</p>
                    <span x-show="obErrorCount > obRowErrors.length" class="text-xs text-gray-400" x-text="'(showing first ' + obRowErrors.length + ' of ' + obErrorCount + ')'"></span>
                </div>
                <div class="border border-red-100 rounded-lg overflow-hidden">
                    <div class="max-h-56 overflow-y-auto divide-y divide-red-50">
                        <template x-for="(err, idx) in obRowErrors" :key="idx">
                            <div class="px-3 py-2 flex items-start gap-2 bg-white hover:bg-red-50 transition-colors">
                                <svg class="w-3.5 h-3.5 text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                </svg>
                                <span class="text-xs text-gray-600" x-text="err"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div x-show="obStatus === 'completed' || obStatus === 'failed'" x-cloak class="pt-2 flex items-center gap-3">
                <a href="{{ route('settings.opening-balance.import') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    Import another file
                </a>
                <a href="{{ route('grns.index') }}" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                    View GRNs
                </a>
            </div>

        </div>
    </div>

</div>

<script>
function openingBalanceImport(initialObJobId, progressUrlTemplate) {
    return {
        obJobId: initialObJobId,
        obStatus: 'queued',
        obTotal: 0,
        obProcessed: 0,
        obInserted: 0,
        obErrorCount: 0,
        obRowErrors: [],
        obFailMessage: '',
        uploading: false,
        selectedFileName: '',

        get obProgressPercent() {
            if (!this.obTotal) return 0;
            return Math.min(100, Math.round((this.obProcessed / this.obTotal) * 100));
        },

        get statusLabel() {
            return {
                queued:     'Import queued…',
                processing: 'Importing opening balances…',
                completed:  'Opening balance import complete',
                failed:     'Import failed',
                not_found:  'Import status unavailable',
            }[this.obStatus] ?? 'Checking status…';
        },

        get statusSubLabel() {
            if (this.obStatus === 'completed') {
                return `${this.obInserted} rows imported · ${this.obErrorCount} errors`;
            }
            if (this.obStatus === 'processing') {
                return 'This may take a moment. You can leave this page — the import will continue.';
            }
            if (this.obStatus === 'queued') {
                return 'Import queued… waiting for a queue worker to start processing.';
            }
            return '';
        },

        init() {
            if (this.obJobId) this.poll();
        },

        async poll() {
            if (!this.obJobId) return;
            try {
                const res  = await fetch(progressUrlTemplate.replace(':jobId', this.obJobId), { headers: { Accept: 'application/json' } });
                if (res.status === 404) { this.obStatus = 'not_found'; return; }
                const data = await res.json();
                this.obStatus      = data.status      ?? 'queued';
                this.obTotal       = data.total        ?? 0;
                this.obProcessed   = data.processed    ?? 0;
                this.obInserted    = data.inserted      ?? 0;
                this.obErrorCount  = data.error_count  ?? 0;
                this.obRowErrors   = data.errors        ?? [];
                this.obFailMessage = data.message       ?? '';
            } catch (e) { /* network blip — keep polling */ }

            if (this.obStatus !== 'completed' && this.obStatus !== 'failed' && this.obStatus !== 'not_found') {
                setTimeout(() => this.poll(), 1500);
            }
        },

        onFileChange(e) {
            const f = e.target.files?.[0];
            this.selectedFileName = f ? f.name : '';
        },

        handleDrop(e) {
            if (this.uploading) return;
            const f = e.dataTransfer?.files?.[0];
            if (!f) return;
            if (!f.name.match(/\.(xlsx|xls)$/i)) { alert('Only .xlsx files are accepted.'); return; }
            const inp = document.getElementById('ob_import_file');
            const dt  = new DataTransfer(); dt.items.add(f); inp.files = dt.files;
            this.selectedFileName = f.name;
        },
    };
}
</script>
@endsection
