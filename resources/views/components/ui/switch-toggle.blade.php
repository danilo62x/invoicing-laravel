@props([
    'checked' => 'false',
    'toggle' => '',
    'size' => 'md',
])
<button type="button" role="switch" :aria-checked="{{ $checked }}" @click="{{ $toggle }}"
    class="relative inline-flex shrink-0 items-center rounded-full transition {{ $size === 'sm' ? 'h-5 w-9' : 'h-6 w-11' }}"
    :class="{{ $checked }} ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'">
    <span class="inline-block transform rounded-full bg-white shadow-theme-xs transition {{ $size === 'sm' ? 'h-4 w-4' : 'h-5 w-5' }}"
        :class="{{ $checked }} ? '{{ $size === 'sm' ? 'translate-x-4' : 'translate-x-5' }}' : 'translate-x-1'"></span>
</button>
