<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16 lg:px-8" x-data>
        <header class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="features.eyebrow" x-text="$t('features.eyebrow')">Recursos</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md"
                data-i18n="features.title" x-text="$t('features.title')">Tudo que o financeiro de um prestador de serviço precisa</h1>
            <p class="mt-3 text-muted" data-i18n="features.subtitle" x-text="$t('features.subtitle')"></p>
        </header>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($featureKeys as $key)
                <x-iv.feature-card :icon="$featureIcons[$key]" :featureKey="$key" :bullets="true" />
            @endforeach
        </div>

        {{-- Detalhamento alternado --}}
        <section class="mt-16">
            <h2 class="font-bold text-heading text-title-sm" data-i18n="features.detailTitle" x-text="$t('features.detailTitle')">Como cada parte funciona</h2>
            <div class="mt-8 space-y-6">
                @foreach ($featureKeys as $index => $key)
                    <div class="surface-card grid items-center gap-8 rounded-2xl border p-6 md:p-8 lg:grid-cols-2 {{ $index % 2 === 1 ? 'lg:[&>*:first-child]:order-2' : '' }}">
                        <div>
                            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                <x-icon name="{{ $featureIcons[$key] }}" :size="22" />
                            </span>
                            <h3 class="mt-4 text-lg font-semibold text-heading"
                                data-i18n="featureList.{{ $key }}.title" x-text="$t('featureList.{{ $key }}.title')"></h3>
                            <p class="mt-2 text-sm text-muted"
                                data-i18n="featureList.{{ $key }}.desc" x-text="$t('featureList.{{ $key }}.desc')"></p>
                        </div>
                        <ul class="space-y-3">
                            @foreach (['b1', 'b2', 'b3'] as $b)
                                <li class="flex items-start gap-3 rounded-xl border border-themed px-4 py-3 text-sm text-body">
                                    <x-icon name="check-circle" :size="18" class="mt-0.5 shrink-0 text-success-500" />
                                    <span data-i18n="featureList.{{ $key }}.{{ $b }}" x-text="$t('featureList.{{ $key }}.{{ $b }}')"></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-16 overflow-hidden rounded-3xl bg-brand-500 px-6 py-12 text-center sm:px-12">
            <h2 class="mx-auto max-w-2xl font-bold text-white text-title-sm"
                data-i18n="features.ctaTitle" x-text="$t('features.ctaTitle')">Quer ver com os seus números?</h2>
            <p class="mx-auto mt-3 max-w-xl text-brand-100" data-i18n="features.ctaSubtitle" x-text="$t('features.ctaSubtitle')"></p>
            <a href="{{ route('register') }}"
                class="mt-8 inline-flex h-12 items-center gap-2 rounded-xl bg-white px-6 text-sm font-semibold text-brand-600 transition hover:bg-brand-25">
                <span data-i18n="features.ctaButton" x-text="$t('features.ctaButton')">Começar agora</span>
                <x-icon name="arrow-right" :size="18" />
            </a>
        </section>
    </div>
</x-layout.public>
