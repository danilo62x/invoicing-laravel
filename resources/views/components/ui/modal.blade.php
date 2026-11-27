@props([
    'show' => 'false',
    'close' => '',
    'size' => 'md',
])
@php($sizes = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-2xl', 'xl' => 'max-w-4xl'])
{{-- Modal genérico — espelha components/ui/ModalBase.tsx. Fica sempre marcado
     como `no-print`: em papel só o documento da fatura vai para a folha. --}}
<div x-show="{{ $show }}" x-cloak x-transition.opacity
    @keydown.escape.window="{{ $close }}"
    @click.self="{{ $close }}"
    class="no-print fixed inset-0 z-[80] flex items-start justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-sm">
    <div class="surface-card relative my-auto w-full overflow-hidden rounded-2xl border shadow-theme-xl {{ $sizes[$size] ?? $sizes['md'] }}">
        <div class="flex items-center justify-between border-b border-themed px-5 py-4">
            <div>
                <h3 class="text-base font-semibold text-heading">{{ $title ?? '' }}</h3>
                @isset($subtitle)
                    <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                @endisset
            </div>
            <button type="button" aria-label="Fechar" @click="{{ $close }}"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                <x-icon name="x" :size="20" />
            </button>
        </div>
        <div class="max-h-[70vh] overflow-y-auto px-5 py-5">{{ $slot }}</div>
        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-themed px-5 py-3">{{ $footer }}</div>
        @endisset
    </div>
</div>
