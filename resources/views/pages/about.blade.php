<x-layout.public :pageTitle="$pageTitle ?? null">
    @php($values = [
        ['key' => 'numbers', 'icon' => 'calculator'],
        ['key' => 'simple', 'icon' => 'zap'],
        ['key' => 'support', 'icon' => 'message-circle'],
    ])
    @php($numbers = [
        ['value' => '3.200', 'key' => 'home.stats.companies'],
        ['value' => '84 mil', 'key' => 'home.stats.invoices'],
        ['value' => '11', 'key' => 'home.stats.hours'],
        ['value' => '4,8', 'key' => 'home.stats.rating'],
    ])

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16 lg:px-8" x-data>
        <header class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="about.eyebrow" x-text="$t('about.eyebrow')">Sobre</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md"
                data-i18n="about.title" x-text="$t('about.title')">Nasceu de um fechamento de mês que não fechava</h1>
            <p class="mt-3 text-muted" data-i18n="about.subtitle" x-text="$t('about.subtitle')"></p>
        </header>

        {{-- História --}}
        <section class="mt-12 grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="text-lg font-semibold text-heading" data-i18n="about.storyTitle" x-text="$t('about.storyTitle')">A história</h2>
                <p class="mt-3 text-sm text-muted" data-i18n="about.story1" x-text="$t('about.story1')"></p>
                <p class="mt-3 text-sm text-muted" data-i18n="about.story2" x-text="$t('about.story2')"></p>
            </div>
            <div class="surface-card rounded-2xl border p-6">
                <h3 class="text-sm font-semibold text-heading" data-i18n="about.numbersTitle" x-text="$t('about.numbersTitle')">Hoje em números</h3>
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    @foreach ($numbers as $n)
                        <div>
                            <dt class="text-title-sm font-bold text-brand-500">{{ $n['value'] }}</dt>
                            <dd class="mt-1 text-xs text-muted" data-i18n="{{ $n['key'] }}" x-text="$t('{{ $n['key'] }}')"></dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        {{-- Linha do tempo --}}
        <section class="mt-16">
            <h2 class="font-bold text-heading text-title-sm" data-i18n="about.timelineTitle" x-text="$t('about.timelineTitle')">Linha do tempo</h2>
            <ol class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($timelineKeys as $index => $key)
                    <li class="surface-card relative rounded-2xl border p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500 text-xs font-bold text-white">{{ $index + 1 }}</span>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-brand-500"
                            data-i18n="timeline.{{ $key }}.year" x-text="$t('timeline.{{ $key }}.year')"></p>
                        <h3 class="mt-1 text-sm font-semibold text-heading"
                            data-i18n="timeline.{{ $key }}.title" x-text="$t('timeline.{{ $key }}.title')"></h3>
                        <p class="mt-2 text-xs text-muted"
                            data-i18n="timeline.{{ $key }}.desc" x-text="$t('timeline.{{ $key }}.desc')"></p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Valores --}}
        <section class="mt-16">
            <h2 class="font-bold text-heading text-title-sm" data-i18n="about.valuesTitle" x-text="$t('about.valuesTitle')">No que a gente não abre mão</h2>
            <div class="mt-8 grid gap-6 lg:grid-cols-3">
                @foreach ($values as $value)
                    <div class="surface-card rounded-2xl border p-6">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                            <x-icon name="{{ $value['icon'] }}" :size="20" />
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-heading"
                            data-i18n="values.{{ $value['key'] }}.title" x-text="$t('values.{{ $value['key'] }}.title')"></h3>
                        <p class="mt-2 text-sm text-muted"
                            data-i18n="values.{{ $value['key'] }}.desc" x-text="$t('values.{{ $value['key'] }}.desc')"></p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Time --}}
        <section class="mt-16">
            <h2 class="font-bold text-heading text-title-sm" data-i18n="about.teamTitle" x-text="$t('about.teamTitle')">Quem toca o dia a dia</h2>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($team as $member)
                    <x-iv.team-card :memberKey="$member['key']" :image="$member['image']" />
                @endforeach
            </div>
        </section>
    </div>
</x-layout.public>
