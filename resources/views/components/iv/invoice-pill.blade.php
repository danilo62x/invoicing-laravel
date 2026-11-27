@props(['status' => 'status'])
{{-- Status EFETIVO da fatura (passe `ivHelpers.effectiveStatus(inv)`, nunca
     `inv.status`) — espelha components/iv/StatusPill.tsx → InvoicePill. --}}
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
    :class="{
        'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300': ['rascunho', 'cancelada'].includes({{ $status }}),
        'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400': {{ $status }} === 'enviada',
        'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500': {{ $status }} === 'paga',
        'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500': {{ $status }} === 'vencida',
    }">
    <template x-if="{{ $status }} === 'rascunho'"><x-icon name="edit" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $status }} === 'enviada'"><x-icon name="mail" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $status }} === 'paga'"><x-icon name="check-circle" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $status }} === 'vencida'"><x-icon name="alert-triangle" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $status }} === 'cancelada'"><x-icon name="x" :size="12" :strokeWidth="2.2" /></template>
    <span x-text="$t('invoiceStatuses.' + ({{ $status }}))"></span>
</span>
