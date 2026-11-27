<x-layout.public :pageTitle="$pageTitle ?? null">
    @php($comparison = ['invoices', 'clients', 'quotes', 'recurring', 'expenses', 'reports', 'export', 'multiUser', 'api', 'support'])

    {{-- O plano anual dá dois meses grátis: 10/12 do preço mensal. --}}
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16 lg:px-8"
        x-data="{ yearly: false, factor: 10 / 12 }">
        <header class="mx-auto max-w-2xl text-center">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="pricing.eyebrow" x-text="$t('pricing.eyebrow')">Preços</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md"
                data-i18n="pricing.title" x-text="$t('pricing.title')">Escolha pelo volume de faturas</h1>
            <p class="mt-3 text-muted" data-i18n="pricing.subtitle" x-text="$t('pricing.subtitle')"></p>

            <div class="mt-8 inline-flex rounded-xl border border-themed p-1">
                <button type="button" @click="yearly = false"
                    class="rounded-lg px-4 py-2 text-sm font-medium transition"
                    :class="!yearly ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'"
                    data-i18n="pricing.monthly" x-text="$t('pricing.monthly')">Mensal</button>
                <button type="button" @click="yearly = true"
                    class="rounded-lg px-4 py-2 text-sm font-medium transition"
                    :class="yearly ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'"
                    data-i18n="pricing.yearly" x-text="$t('pricing.yearly')">Anual</button>
            </div>
        </header>

        <div class="mt-12 grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <x-iv.plan-card :plan="$plan"
                    price="yearly ? ivHelpers.round2({{ $plan['price'] }} * factor) : {{ $plan['price'] }}"
                    yearly="yearly" />
            @endforeach
        </div>

        <p class="mt-6 flex items-center justify-center gap-2 text-xs text-muted">
            <x-icon name="shield-check" :size="15" />
            <span data-i18n="pricing.guarantee" x-text="$t('pricing.guarantee')"></span>
        </p>

        {{-- Comparativo --}}
        <section class="mt-16">
            <div class="surface-card overflow-x-auto rounded-2xl border">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left">
                            <th class="px-5 py-4 font-medium text-muted" data-i18n="home.plans.all" x-text="$t('home.plans.all')">Comparar todos os recursos</th>
                            @foreach ($plans as $plan)
                                <th class="px-5 py-4 text-center font-semibold text-heading"
                                    data-i18n="plans.{{ $plan['key'] }}.name" x-text="$t('plans.{{ $plan['key'] }}.name')"></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        @foreach ($comparison as $feature)
                            <tr>
                                <td class="px-5 py-3 text-body" data-i18n="planFeatures.{{ $feature }}" x-text="$t('planFeatures.{{ $feature }}')"></td>
                                @foreach ($plans as $plan)
                                    <td class="px-5 py-3 text-center">
                                        @if (in_array($feature, $plan['featureKeys'], true))
                                            <x-icon name="check" :size="18" class="mx-auto text-success-500" />
                                        @else
                                            <span class="text-gray-300 dark:text-gray-700">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- FAQ --}}
        <section class="mt-16">
            <h2 class="font-bold text-heading text-title-sm" data-i18n="pricing.faqTitle" x-text="$t('pricing.faqTitle')">Perguntas frequentes</h2>
            <div class="mt-6">
                <x-iv.faq-accordion :keys="$faqKeys" />
            </div>
        </section>
    </div>
</x-layout.public>
