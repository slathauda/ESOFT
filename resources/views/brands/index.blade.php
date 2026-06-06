@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Brands</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">Organize and manage your product brands</p>
        </div>
        <a href="{{ route('brands.create') }}"
           class="inline-flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-lg shadow-blue-200 transition-all hover:-translate-y-0.5 active:translate-y-0">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Brand
        </a>
    </div>



    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-8">
        <form method="GET" action="{{ route('brands.index') }}">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 ml-1">Search</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Brand name..."
                            class="w-full rounded-xl border-gray-200 border pl-10 pr-4 py-3 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none bg-gray-50/50"
                        />
                    </div>
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 ml-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-200 border px-4 py-3 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none bg-gray-50/50 appearance-none">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 bg-gray-900 hover:bg-black text-white font-bold py-3 px-4 rounded-xl transition-all shadow-md active:scale-95">
                        Filter
                    </button>
                    @if($search !== '' || $categoryId)
                        <a href="{{ route('brands.index') }}"
                           class="bg-white border border-gray-200 text-gray-500 hover:text-gray-700 p-3 rounded-xl transition-all hover:bg-gray-50 active:scale-95 shadow-sm"
                           title="Clear filters">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    @if($brands->isEmpty())
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-gray-50 rounded-full mb-4">
                <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">No brands found</h3>
            <p class="text-gray-500 mb-6 max-w-xs mx-auto text-sm">We couldn't find any brands matching your current selection. Try broadening your search.</p>
            <a href="{{ route('brands.create') }}" class="inline-flex items-center px-6 py-3 bg-blue-50 text-blue-700 font-bold rounded-xl hover:bg-blue-100 transition-colors">
                Create a new brand
            </a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Brand</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($brands as $brand)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-900">{{ $brand->name }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-600 border border-indigo-100">
                                    {{ $brand->category->name ?? 'Uncategorized' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-gray-500 max-w-xs truncate">{{ $brand->description ?? '—' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('brands.edit', $brand) }}"
                                   class="inline-flex items-center px-3 py-1.5 text-sm font-bold text-blue-700 bg-white border border-blue-100 rounded-xl hover:bg-blue-600 hover:text-white hover:border-blue-600 transition-all mr-1">
                                    Edit
                                </a>
                                <form action="{{ route('brands.destroy', $brand) }}"
                                      method="POST"
                                      data-confirm-delete="true"
                                      data-brand-name="{{ $brand->name }}"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center px-3 py-1.5 text-sm font-bold text-red-600 bg-white border border-red-100 rounded-xl hover:bg-red-600 hover:text-white hover:border-red-600 transition-all">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden space-y-3">
            @foreach($brands as $brand)
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
                    <div class="mb-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-600 border border-indigo-100 mb-2">
                            {{ $brand->category->name ?? 'Uncategorized' }}
                        </span>
                        <h3 class="text-base font-bold text-gray-900">{{ $brand->name }}</h3>
                        @if($brand->description)
                            <p class="text-sm text-gray-500 mt-1 line-clamp-2">{{ $brand->description }}</p>
                        @else
                            <p class="text-sm text-gray-300 italic mt-1">No description provided</p>
                        @endif
                    </div>
                    <div class="flex gap-2 pt-2 border-t border-gray-100">
                        <a href="{{ route('brands.edit', $brand) }}"
                           class="flex-1 inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-blue-700 bg-white border border-blue-100 rounded-xl hover:bg-blue-600 hover:text-white hover:border-blue-600 transition-all">
                            Edit
                        </a>
                        <form action="{{ route('brands.destroy', $brand) }}"
                              method="POST"
                              data-confirm-delete="true"
                              data-brand-name="{{ $brand->name }}"
                              class="flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-red-600 bg-white border border-red-100 rounded-xl hover:bg-red-600 hover:text-white hover:border-red-600 transition-all">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$brands" />

    @endif

</div>

<!-- Custom confirmation dialog -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-gray-900/50"></div>
    <div class="relative mx-auto mt-24 w-[92%] max-w-md">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="p-5">
                <h2 class="text-lg font-bold text-gray-800">Delete brand?</h2>
                <p class="mt-2 text-sm text-gray-600">
                    This will permanently delete <span id="deleteModalName" class="font-semibold text-gray-800"></span>.
                </p>
                <p class="mt-1 text-xs text-gray-500">If it has products, deletion will be blocked.</p>
            </div>
            <div class="px-5 pb-5 flex gap-2">
                <button type="button" id="deleteModalCancel"
                        class="flex-1 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                    Cancel
                </button>
                <button type="button" id="deleteModalConfirm"
                        class="flex-1 px-4 py-2.5 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">
                    Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
  (function () {
    const modal = document.getElementById('deleteModal');
    const modalName = document.getElementById('deleteModalName');
    const cancelBtn = document.getElementById('deleteModalCancel');
    const confirmBtn = document.getElementById('deleteModalConfirm');
    if (!modal || !modalName || !cancelBtn || !confirmBtn) return;

    let pendingForm = null;

    function openModal(form) {
      pendingForm = form;
      const name = form.getAttribute('data-brand-name') || 'this brand';
      modalName.textContent = name;
      modal.classList.remove('hidden');
      modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
      pendingForm = null;
      modal.classList.add('hidden');
      modal.setAttribute('aria-hidden', 'true');
    }

    document.addEventListener('submit', function (e) {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (!form.matches('form[data-confirm-delete="true"]')) return;
      e.preventDefault();
      openModal(form);
    }, true);

    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });

    confirmBtn.addEventListener('click', function () {
      if (!pendingForm) return;
      const form = pendingForm;
      closeModal();
      form.submit();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
      }
    });
  })();
</script>
@endsection

