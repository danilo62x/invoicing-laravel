@props(['active' => 'active'])
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
    :class="{{ $active }}
        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
        : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'">
    <span class="h-1.5 w-1.5 rounded-full" :class="{{ $active }} ? 'bg-success-500' : 'bg-gray-400'"></span>
    <span x-text="$t({{ $active }} ? 'recurring.active' : 'recurring.paused')"></span>
</span>
