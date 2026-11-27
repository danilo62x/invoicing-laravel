@props([
    'keys' => [],
    'prefix' => 'faq',
])
<div x-data="{ open: @js($keys[0] ?? null) }"
    class="divide-y divide-[color:var(--tx-border)] overflow-hidden rounded-2xl border border-themed surface-card">
    @foreach ($keys as $key)
        <div>
            <button type="button" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'"
                :aria-expanded="open === '{{ $key }}'"
                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left">
                <span class="text-sm font-medium text-heading"
                    data-i18n="{{ $prefix }}.{{ $key }}.q" x-text="$t('{{ $prefix }}.{{ $key }}.q')"></span>
                <x-icon name="chevron-down" :size="18" class="shrink-0 text-muted transition-transform"
                    ::class="open === '{{ $key }}' ? 'rotate-180' : ''" />
            </button>
            <p x-show="open === '{{ $key }}'" x-collapse class="px-5 pb-5 text-sm text-muted"
                data-i18n="{{ $prefix }}.{{ $key }}.a" x-text="$t('{{ $prefix }}.{{ $key }}.a')"></p>
        </div>
    @endforeach
</div>
