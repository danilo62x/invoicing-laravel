@props([
    'icon' => 'receipt',
    'featureKey' => '',
    'bullets' => false,
])
<div class="surface-card flex h-full flex-col rounded-2xl border p-6 transition hover:shadow-theme-md" x-data>
    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
        <x-icon name="{{ $icon }}" :size="22" />
    </span>
    <h3 class="mt-5 text-base font-semibold text-heading"
        data-i18n="featureList.{{ $featureKey }}.title" x-text="$t('featureList.{{ $featureKey }}.title')"></h3>
    <p class="mt-2 flex-1 text-sm text-muted"
        data-i18n="featureList.{{ $featureKey }}.desc" x-text="$t('featureList.{{ $featureKey }}.desc')"></p>
    @if ($bullets)
        <ul class="mt-4 space-y-1.5">
            @foreach (['b1', 'b2', 'b3'] as $b)
                <li class="flex items-start gap-2 text-sm text-muted">
                    <x-icon name="check" :size="15" class="mt-0.5 shrink-0 text-success-500" />
                    <span data-i18n="featureList.{{ $featureKey }}.{{ $b }}" x-text="$t('featureList.{{ $featureKey }}.{{ $b }}')"></span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
