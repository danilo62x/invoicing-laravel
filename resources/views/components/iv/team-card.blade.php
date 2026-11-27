@props([
    'memberKey' => '',
    'image' => '',
])
<div class="surface-card rounded-2xl border p-5 text-center" x-data>
    <img src="{{ $image }}" :alt="$t('team.{{ $memberKey }}.name')" loading="lazy"
        class="mx-auto h-20 w-20 rounded-full object-cover">
    <h3 class="mt-4 text-sm font-semibold text-heading"
        data-i18n="team.{{ $memberKey }}.name" x-text="$t('team.{{ $memberKey }}.name')"></h3>
    <p class="text-xs text-brand-600 dark:text-brand-400"
        data-i18n="team.{{ $memberKey }}.role" x-text="$t('team.{{ $memberKey }}.role')"></p>
    <p class="mt-2 text-xs text-muted"
        data-i18n="team.{{ $memberKey }}.bio" x-text="$t('team.{{ $memberKey }}.bio')"></p>
</div>
