@props([
    'show' => 'false',
    'close' => '',
    'width' => 'max-w-lg',
])
{{-- Gaveta lateral (extrato do cliente) — espelha components/ui/Drawer.tsx. --}}
<div x-show="{{ $show }}" x-cloak class="no-print fixed inset-0 z-[70]">
    <div x-show="{{ $show }}" x-transition.opacity class="absolute inset-0 bg-gray-900/50" @click="{{ $close }}"></div>
    <aside role="dialog"
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        @keydown.escape.window="{{ $close }}"
        class="surface-card absolute right-0 top-0 flex h-full w-full {{ $width }} flex-col border-l shadow-theme-xl">
        <div class="flex items-start justify-between border-b border-themed px-5 py-4">
            <div>
                <h2 class="text-lg font-semibold text-heading">{{ $title ?? '' }}</h2>
                @isset($subtitle)
                    <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                @endisset
            </div>
            <button type="button" @click="{{ $close }}" aria-label="Fechar"
                class="flex h-9 w-9 items-center justify-center rounded-full text-muted hover:text-heading">
                <x-icon name="x" :size="20" />
            </button>
        </div>
        <div class="flex-1 overflow-y-auto px-5 py-4">{{ $slot }}</div>
    </aside>
</div>
