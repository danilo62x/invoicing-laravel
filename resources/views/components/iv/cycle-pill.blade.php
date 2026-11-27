@props(['cycle' => 'cycle'])
<span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
    <x-icon name="refresh-cw" :size="12" :strokeWidth="2.2" />
    <span x-text="$t('cycles.' + ({{ $cycle }}))"></span>
</span>
