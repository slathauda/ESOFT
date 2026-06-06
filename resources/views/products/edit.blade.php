@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center">
        <a href="{{ route('products.index') }}" class="text-gray-500 hover:text-gray-700 mr-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Edit Product</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <form action="{{ route('products.update', $product) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-5">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Product Name *</label>
                <input type="text" name="name" id="name" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-500 @enderror" value="{{ old('name', $product->name) }}">
                @error('name') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                <select name="category_id" id="category_id" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('category_id') border-red-500 @enderror">
                    <option value="">Select Category...</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="sub_category_id" class="block text-sm font-medium text-gray-700 mb-1">Subcategory (Optional)</label>
                <select name="sub_category_id" id="sub_category_id" class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('sub_category_id') border-red-500 @enderror">
                    <option value="">No Subcategory</option>
                    @foreach($categories as $cat)
                        @foreach($cat->subCategories as $sub)
                            <option value="{{ $sub->id }}"
                                    data-category-id="{{ $cat->id }}"
                                    {{ old('sub_category_id', $product->sub_category_id) == $sub->id ? 'selected' : '' }}>
                                {{ $cat->name }} — {{ $sub->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
                @error('sub_category_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="brand_id" class="block text-sm font-medium text-gray-700 mb-1">Brand (Optional)</label>
                <select name="brand_id" id="brand_id" class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('brand_id') border-red-500 @enderror">
                    <option value="">No Brand</option>
                    @foreach($categories as $cat)
                        @foreach($cat->brands as $brand)
                            <option value="{{ $brand->id }}"
                                    data-category-id="{{ $cat->id }}"
                                    {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>
                                {{ $cat->name }} — {{ $brand->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
                @error('brand_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" id="description" rows="3" class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('description') border-red-500 @enderror">{{ old('description', $product->description) }}</textarea>
                @error('description') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="barcode" class="block text-sm font-medium text-gray-700 mb-1">Barcode (Optional)</label>
                <input type="text" name="barcode" id="barcode"
                       data-barcode-type="{{ $barcodeType }}"
                       data-barcode-value="{{ old('barcode', $product->barcode) }}"
                       class="w-full rounded-lg border-gray-300 border p-3 font-mono focus:ring-blue-500 focus:border-blue-500 @error('barcode') border-red-500 @enderror"
                       value="{{ old('barcode', $product->barcode) }}"
                       placeholder="e.g. 6291041500213">
                @error('barcode') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-gray-400">Leave blank to remove. Must be unique. Format: <span class="font-medium">{{ $barcodeType }}</span>.</p>
            </div>

            <div class="mb-5">
                <label for="reorder_level" class="block text-sm font-medium text-gray-700 mb-1">
                    Reorder Level <span class="text-gray-400 font-normal">(Optional)</span>
                </label>
                <input type="number" name="reorder_level" id="reorder_level" min="0"
                       class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('reorder_level') border-red-500 @enderror"
                       value="{{ old('reorder_level', $product->reorder_level) }}"
                       placeholder="e.g. 10">
                @error('reorder_level')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-400">Minimum quantity before a reorder is triggered. Leave blank to disable alerts.</p>
            </div>

            <div id="barcode-preview-wrap" class="mb-5 hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">Barcode Preview</label>
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 flex justify-center">
                    <svg id="barcode-preview"></svg>
                </div>
                <p id="barcode-error" class="mt-1 text-xs text-red-500 hidden">Invalid barcode value for the selected format.</p>
                <div class="mt-2 flex justify-end">
                    <button type="button" id="download-barcode-btn"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-medium text-blue-700 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        Download PNG
                    </button>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-gray-100">
                <a href="{{ route('products.index') }}" class="px-5 py-3 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</a>
                <button type="submit" class="px-5 py-3 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300">Update Product</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
  (function () {
    const barcodeInput   = document.getElementById('barcode');
    const previewWrap    = document.getElementById('barcode-preview-wrap');
    const previewSvg     = document.getElementById('barcode-preview');
    const barcodeError   = document.getElementById('barcode-error');
    const downloadBtn    = document.getElementById('download-barcode-btn');
    const barcodeType    = barcodeInput ? barcodeInput.dataset.barcodeType || 'CODE128' : 'CODE128';

    function renderBarcode(val) {
      if (!val) { previewWrap.classList.add('hidden'); return; }
      try {
        JsBarcode(previewSvg, val, { format: barcodeType, displayValue: true, fontSize: 14, margin: 10 });
        previewWrap.classList.remove('hidden');
        barcodeError.classList.add('hidden');
        if (downloadBtn) downloadBtn.dataset.barcodeVal = val;
      } catch (e) {
        previewWrap.classList.remove('hidden');
        previewSvg.innerHTML = '';
        barcodeError.classList.remove('hidden');
        if (downloadBtn) downloadBtn.dataset.barcodeVal = '';
      }
    }

    if (barcodeInput) {
      barcodeInput.addEventListener('input', function () { renderBarcode(this.value.trim()); });
      if (barcodeInput.value.trim()) renderBarcode(barcodeInput.value.trim());
    }

    if (downloadBtn) {
      downloadBtn.addEventListener('click', function () {
        const val = this.dataset.barcodeVal || (barcodeInput ? barcodeInput.value.trim() : '');
        if (!val) return;
        try {
          const canvas = document.createElement('canvas');
          JsBarcode(canvas, val, { format: barcodeType, displayValue: true, fontSize: 14, margin: 10 });
          const link = document.createElement('a');
          link.download = 'barcode-' + val + '.png';
          link.href = canvas.toDataURL('image/png');
          link.click();
        } catch (e) { /* invalid barcode */ }
      });
    }
  })();

  (function () {
    const categorySelect = document.getElementById('category_id');
    const subCategorySelect = document.getElementById('sub_category_id');
    const brandSelect = document.getElementById('brand_id');
    if (!categorySelect || !subCategorySelect || !brandSelect) return;

    const allOptions = Array.from(subCategorySelect.querySelectorAll('option')).filter(o => o.value !== '');
    const allBrandOptions = Array.from(brandSelect.querySelectorAll('option')).filter(o => o.value !== '');

    function filter() {
      const categoryId = categorySelect.value;
      allOptions.forEach((opt) => {
        const matches = !categoryId || opt.dataset.categoryId === categoryId;
        opt.hidden = !matches;
        opt.disabled = !matches;
      });

      const selected = subCategorySelect.options[subCategorySelect.selectedIndex];
      if (selected && selected.value && (selected.hidden || selected.disabled)) {
        subCategorySelect.value = '';
      }

      allBrandOptions.forEach((opt) => {
        const matches = !categoryId || opt.dataset.categoryId === categoryId;
        opt.hidden = !matches;
        opt.disabled = !matches;
      });

      const selectedBrand = brandSelect.options[brandSelect.selectedIndex];
      if (selectedBrand && selectedBrand.value && (selectedBrand.hidden || selectedBrand.disabled)) {
        brandSelect.value = '';
      }
    }

    categorySelect.addEventListener('change', filter);
    filter();
  })();
</script>
@endsection
