@php
    $messages = [];
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        if (session($type)) {
            $messages[] = ['type' => $type, 'message' => session($type)];
        }
    }

    $styles = [
        'success' => 'bg-green-50 border-green-400 text-green-800',
        'error'   => 'bg-red-50 border-red-400 text-red-800',
        'warning' => 'bg-amber-50 border-amber-400 text-amber-800',
        'info'    => 'bg-blue-50 border-blue-400 text-blue-800',
    ];

    $iconColors = [
        'success' => 'text-green-500',
        'error'   => 'text-red-500',
        'warning' => 'text-amber-500',
        'info'    => 'text-blue-500',
    ];
@endphp

@if(count($messages) > 0)
<div
    class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 w-80 max-w-[calc(100vw-2rem)] pointer-events-none"
    role="status"
    aria-live="polite"
>
    @foreach($messages as $idx => $msg)
    @php $type = $msg['type']; @endphp
    <div
        x-data="{ show: false }"
        x-init="setTimeout(() => { show = true; setTimeout(() => show = false, 4500); }, {{ $idx * 150 }})"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
        style="display:none"
        class="pointer-events-auto shadow-lg rounded-lg border px-4 py-3 flex items-start gap-3 text-sm {{ $styles[$type] ?? $styles['info'] }}"
    >
        {{-- Icon --}}
        <div class="shrink-0 mt-0.5 {{ $iconColors[$type] ?? $iconColors['info'] }}">
            @if($type === 'success')
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            @elseif($type === 'error')
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            @elseif($type === 'warning')
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            @else
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            @endif
        </div>

        {{-- Message --}}
        <p class="flex-1 font-medium leading-snug">{{ $msg['message'] }}</p>

        {{-- Close button --}}
        <button
            @click="show = false"
            class="shrink-0 -mr-1 -mt-0.5 p-1 rounded opacity-60 hover:opacity-100 transition-opacity"
            aria-label="Dismiss"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
    @endforeach
</div>
@endif
