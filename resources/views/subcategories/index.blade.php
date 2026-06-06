@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-4 flex items-center justify-between gap-3">
        <div class="flex items-center min-w-0">
            <a href="{{ route('categories.index') }}" class="text-gray-500 hover:text-gray-700 mr-3 shrink-0" aria-label="Back to categories">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight truncate">{{ $category->name }}</h1>
                <p class="text-xs sm:text-sm text-gray-500 truncate">Manage subcategories</p>
            </div>
        </div>
        <a href="{{ route('categories.subcategories.create', $category) }}"
           class="shrink-0 inline-flex items-center justify-center bg-green-600 hover:bg-green-700 text-white font-bold px-4 py-2 rounded-lg shadow-sm transition-colors text-sm">
            + Add
        </a>
    </div>

    <form method="GET" action="{{ route('categories.subcategories.index', $category) }}" class="mb-4">
        <div class="flex gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search subcategories..."
                class="w-full rounded-lg border-gray-300 border px-3 py-2 focus:ring-blue-500 focus:border-blue-500"
            />
            @if($search !== '')
                <a href="{{ route('categories.subcategories.index', $category) }}"
                   class="px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                    Clear
                </a>
            @endif
        </div>
    </form>

    @if($subCategories->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-center text-gray-500">
            <p class="mb-2">No subcategories found.</p>
            <a href="{{ route('categories.subcategories.create', $category) }}" class="text-green-700 font-semibold hover:underline">Add a subcategory</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($subCategories as $subCategory)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-gray-800 truncate">{{ $subCategory->name }}</h3>
                            </div>
                            @if($subCategory->description)
                                <p class="mt-1 text-sm text-gray-500">{{ $subCategory->description }}</p>
                            @endif
                        </div>

                        <div class="shrink-0 flex items-center gap-2">
                            <a href="{{ route('categories.subcategories.edit', [$category, $subCategory]) }}"
                               class="inline-flex items-center justify-center px-3 py-2 text-sm font-semibold text-blue-700 bg-blue-50 rounded-lg hover:bg-blue-100">
                                Edit
                            </a>
                            <form action="{{ route('categories.subcategories.destroy', [$category, $subCategory]) }}"
                                  method="POST"
                                  data-confirm-delete="true"
                                  data-subcategory-name="{{ $subCategory->name }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center justify-center px-3 py-2 text-sm font-semibold text-red-700 bg-red-50 rounded-lg hover:bg-red-100">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Custom confirmation dialog -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-gray-900/50"></div>
    <div class="relative mx-auto mt-24 w-[92%] max-w-md">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="p-5">
                <h2 class="text-lg font-bold text-gray-800">Delete subcategory?</h2>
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
      const name = form.getAttribute('data-subcategory-name') || 'this subcategory';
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

