@props(['status' => 'status'])
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
    :class="{
        'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300': {{ $status }} === 'rascunho',
        'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400': {{ $status }} === 'enviado',
        'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500': {{ $status }} === 'aceito',
        'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500': {{ $status }} === 'recusado',
        'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500': {{ $status }} === 'expirado',
    }">
    <span class="h-1.5 w-1.5 rounded-full"
        :class="{
            'bg-gray-400': {{ $status }} === 'rascunho',
            'bg-brand-500': {{ $status }} === 'enviado',
            'bg-success-500': {{ $status }} === 'aceito',
            'bg-error-500': {{ $status }} === 'recusado',
            'bg-warning-500': {{ $status }} === 'expirado',
        }"></span>
    <span x-text="$t('quoteStatuses.' + ({{ $status }}))"></span>
</span>
