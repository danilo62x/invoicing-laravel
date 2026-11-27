@props([
    'plan' => [],
    'price' => null,   // expressão Alpine com o preço já ajustado pelo ciclo
    'yearly' => null,  // expressão Alpine (true quando o toggle está no anual)
])
<div class="surface-card relative flex h-full flex-col rounded-2xl border p-6 {{ $plan['featured'] ? 'border-brand-500 shadow-theme-lg' : '' }}" x-data>
    @if ($plan['featured'])
        <span class="absolute -top-3 left-6 rounded-full bg-brand-500 px-3 py-1 text-xs font-medium text-white"
            data-i18n="pricing.mostPopular" x-text="$t('pricing.mostPopular')">Mais escolhido</span>
    @endif

    <h3 class="text-lg font-semibold text-heading"
        data-i18n="plans.{{ $plan['key'] }}.name" x-text="$t('plans.{{ $plan['key'] }}.name')"></h3>
    <p class="mt-1 text-sm text-muted"
        data-i18n="plans.{{ $plan['key'] }}.pitch" x-text="$t('plans.{{ $plan['key'] }}.pitch')"></p>

    <p class="mt-6 flex items-end gap-1">
        <span class="text-title-sm font-bold text-heading"
            x-text="$currency({{ $price ?? $plan['price'] }})"></span>
        <span class="pb-1.5 text-sm text-muted" data-i18n="pricing.perMonth" x-text="$t('pricing.perMonth')">/mês</span>
    </p>
    @if ($yearly)
        <template x-if="{{ $yearly }}">
            <p class="mt-1 text-xs text-success-600" data-i18n="pricing.yearlyNote" x-text="$t('pricing.yearlyNote')">Dois meses grátis no plano anual</p>
        </template>
    @endif

    <p class="mt-4 text-sm font-medium text-body"
        x-text="$t('pricing.invoicesIncluded', { count: @js($plan['invoices']) })"></p>

    <ul class="mt-5 flex-1 space-y-2">
        @foreach ($plan['featureKeys'] as $key)
            <li class="flex items-start gap-2 text-sm text-muted">
                <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0 text-success-500" />
                <span data-i18n="planFeatures.{{ $key }}" x-text="$t('planFeatures.{{ $key }}')"></span>
            </li>
        @endforeach
    </ul>

    <a href="{{ route('register') }}"
        class="mt-6 flex h-11 items-center justify-center rounded-xl text-sm font-medium transition {{ $plan['featured'] ? 'bg-brand-500 text-white hover:bg-brand-600' : 'border border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800' }}"
        data-i18n="pricing.choose" x-text="$t('pricing.choose')">Começar com este plano</a>
</div>
