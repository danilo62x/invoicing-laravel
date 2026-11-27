@props([
    'icon' => 'package',
    'title' => '',
    'titleFallback' => '',
    'description' => null,
    'descriptionFallback' => '',
])
<div class="flex flex-col items-center justify-center py-16 text-center" x-data>
    <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
        <x-icon name="{{ $icon }}" :size="28" />
    </span>
    <h3 class="mt-5 text-lg font-semibold text-heading" data-i18n="{{ $title }}" x-text="$t('{{ $title }}')">{{ $titleFallback }}</h3>
    @if ($description)
        <p class="mt-2 max-w-sm text-sm text-muted" data-i18n="{{ $description }}" x-text="$t('{{ $description }}')">{{ $descriptionFallback }}</p>
    @endif
    @isset($action)
        <div class="mt-6">{{ $action }}</div>
    @endisset
</div>
