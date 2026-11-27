@props(['method' => 'method'])
<span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
    <template x-if="{{ $method }} === 'pix'"><x-icon name="pix" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $method }} === 'transferencia'"><x-icon name="banknote" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $method }} === 'cartao'"><x-icon name="credit-card" :size="12" :strokeWidth="2.2" /></template>
    <template x-if="{{ $method }} === 'boleto'"><x-icon name="barcode" :size="12" :strokeWidth="2.2" /></template>
    <span x-text="$t('paymentMethods.' + ({{ $method }}))"></span>
</span>
