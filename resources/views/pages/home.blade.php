<x-layout.public :pageTitle="$pageTitle ?? null">
    @php($stats = [
        ['value' => '84 mil', 'key' => 'home.stats.invoices'],
        ['value' => '3.200', 'key' => 'home.stats.companies'],
        ['value' => '11', 'key' => 'home.stats.hours'],
        ['value' => '4,8', 'key' => 'home.stats.rating'],
    ])
    @php($logos = ['Vida Plena', 'TechNova', 'Serra Azul', 'Bom Preço', 'Studio Alfa', 'Andrade'])

    {{-- Hero --}}
    <section class="relative overflow-hidden" x-data>
        <div class="pointer-events-none absolute inset-x-0 -top-40 h-96 bg-brand-500/10 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:py-24 lg:px-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-themed px-3 py-1 text-xs font-medium text-muted">
                    <span class="h-1.5 w-1.5 rounded-full bg-success-500"></span>
                    <span data-i18n="home.hero.badge" x-text="$t('home.hero.badge')">Feito para prestador de serviço e pequena empresa</span>
                </span>
                <h1 class="mt-5 font-bold text-heading text-title-sm sm:text-title-md lg:text-title-lg"
                    data-i18n="home.hero.title" x-text="$t('home.hero.title')">Emita a fatura, receba no prazo e feche o mês sem planilha</h1>
                <p class="mt-5 max-w-xl text-base text-muted sm:text-lg"
                    data-i18n="home.hero.subtitle" x-text="$t('home.hero.subtitle')">Faturas com imposto por item, cobrança recorrente, controle de despesas e relatórios prontos para o contador.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}"
                        class="inline-flex h-12 items-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600">
                        <span data-i18n="home.hero.cta" x-text="$t('home.hero.cta')">Criar minha conta</span>
                        <x-icon name="arrow-right" :size="18" />
                    </a>
                    <a href="{{ route('pricing') }}"
                        class="inline-flex h-12 items-center gap-2 rounded-xl border border-themed px-6 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        data-i18n="home.hero.secondary" x-text="$t('home.hero.secondary')">Ver os planos</a>
                </div>
                <p class="mt-4 text-xs text-muted" data-i18n="home.hero.note" x-text="$t('home.hero.note')">14 dias grátis. Sem cartão de crédito.</p>
            </div>

            {{-- Prévia da fatura --}}
            <div class="surface-card rounded-2xl border p-6 shadow-theme-lg">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-500 text-sm font-bold text-white">CC</span>
                        <div>
                            <p class="text-sm font-semibold text-heading">CC-0022</p>
                            <p class="text-xs text-muted">TechNova Sistemas</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-500/15 dark:text-success-500"
                        data-i18n="invoiceStatuses.paga" x-text="$t('invoiceStatuses.paga')">Paga</span>
                </div>

                <ul class="mt-6 space-y-3 text-sm">
                    <li class="flex items-center justify-between gap-3">
                        <span class="truncate text-muted" data-i18n="home.preview.item1" x-text="$t('home.preview.item1')">Suporte técnico avulso (6 h)</span>
                        <span class="shrink-0 font-medium text-heading" x-text="$currency(882)">R$ 882,00</span>
                    </li>
                    <li class="flex items-center justify-between gap-3">
                        <span class="truncate text-muted" data-i18n="home.preview.item2" x-text="$t('home.preview.item2')">Hospedagem gerenciada (3 meses)</span>
                        <span class="shrink-0 font-medium text-heading" x-text="$currency(387)">R$ 387,00</span>
                    </li>
                </ul>

                <div class="mt-5 space-y-2 border-t border-themed pt-4 text-sm">
                    <div class="flex justify-between text-muted">
                        <span data-i18n="items.taxes" x-text="$t('items.taxes')">Impostos</span>
                        <span x-text="$currency(42)">R$ 42,00</span>
                    </div>
                    <div class="flex justify-between text-base font-bold text-heading">
                        <span data-i18n="items.total" x-text="$t('items.total')">Total</span>
                        <span x-text="$currency(1269)">R$ 1.269,00</span>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-2 rounded-xl bg-success-50 px-4 py-3 text-xs text-success-700 dark:bg-success-500/10 dark:text-success-500">
                    <x-icon name="check-circle" :size="16" />
                    <span x-text="$t('document.settled') + ' — PIX'">Quitada — PIX</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Números --}}
    <section class="border-y border-themed surface-card" x-data>
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 py-10 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ($stats as $s)
                <div>
                    <p class="font-bold text-brand-500 text-title-sm">{{ $s['value'] }}</p>
                    <p class="mt-1 text-sm text-muted" data-i18n="{{ $s['key'] }}" x-text="$t('{{ $s['key'] }}')"></p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Recursos em destaque --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20 lg:px-8" x-data>
        <div class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="home.features.eyebrow" x-text="$t('home.features.eyebrow')">O que você resolve aqui</p>
            <h2 class="mt-2 font-bold text-heading text-title-sm"
                data-i18n="home.features.title" x-text="$t('home.features.title')">Do orçamento ao recebimento, na mesma tela</h2>
            <p class="mt-3 text-muted" data-i18n="home.features.subtitle" x-text="$t('home.features.subtitle')"></p>
        </div>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (array_slice($featureKeys, 0, 3) as $key)
                <x-iv.feature-card :icon="$featureIcons[$key]" :featureKey="$key" />
            @endforeach
        </div>
        <div class="mt-8">
            <a href="{{ route('features') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                <span data-i18n="home.plans.all" x-text="$t('home.plans.all')">Comparar todos os recursos</span>
                <x-icon name="arrow-right" :size="16" />
            </a>
        </div>
    </section>

    {{-- Economia de tempo --}}
    <section class="border-y border-themed bg-gray-50 dark:bg-gray-900/40" x-data>
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                    data-i18n="home.savings.eyebrow" x-text="$t('home.savings.eyebrow')">Quanto custa faturar na mão</p>
                <h2 class="mt-2 font-bold text-heading text-title-sm"
                    data-i18n="home.savings.title" x-text="$t('home.savings.title')">Descubra o tamanho do seu retrabalho</h2>
                <p class="mt-3 text-muted" data-i18n="home.savings.subtitle" x-text="$t('home.savings.subtitle')"></p>
            </div>
            <div class="mt-10">
                <x-iv.savings-calculator />
            </div>
        </div>
    </section>

    {{-- Planos --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20 lg:px-8" x-data>
        <div class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="home.plans.eyebrow" x-text="$t('home.plans.eyebrow')">Planos</p>
            <h2 class="mt-2 font-bold text-heading text-title-sm"
                data-i18n="home.plans.title" x-text="$t('home.plans.title')">Um preço por porte, sem surpresa</h2>
            <p class="mt-3 text-muted" data-i18n="home.plans.subtitle" x-text="$t('home.plans.subtitle')"></p>
        </div>
        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <x-iv.plan-card :plan="$plan" />
            @endforeach
        </div>
    </section>

    {{-- Clientes --}}
    <section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8" x-data>
        <p class="text-center text-sm text-muted" data-i18n="home.trust.title" x-text="$t('home.trust.title')"></p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-x-10 gap-y-4">
            @foreach ($logos as $logo)
                <span class="text-base font-semibold text-gray-400 dark:text-gray-600">{{ $logo }}</span>
            @endforeach
        </div>
    </section>

    {{-- CTA --}}
    <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8" x-data>
        <div class="overflow-hidden rounded-3xl bg-brand-500 px-6 py-14 text-center sm:px-12">
            <h2 class="mx-auto max-w-2xl font-bold text-white text-title-sm"
                data-i18n="home.cta.title" x-text="$t('home.cta.title')">Comece a faturar ainda hoje</h2>
            <p class="mx-auto mt-3 max-w-xl text-brand-100" data-i18n="home.cta.subtitle" x-text="$t('home.cta.subtitle')"></p>
            <a href="{{ route('register') }}"
                class="mt-8 inline-flex h-12 items-center gap-2 rounded-xl bg-white px-6 text-sm font-semibold text-brand-600 transition hover:bg-brand-25">
                <span data-i18n="home.cta.button" x-text="$t('home.cta.button')">Testar 14 dias grátis</span>
                <x-icon name="arrow-right" :size="18" />
            </a>
        </div>
    </section>
</x-layout.public>
