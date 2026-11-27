@props([
    'title' => '',
    'titleFallback' => '',
    'titleRaw' => null,
    'subtitle' => null,
    'subtitleFallback' => '',
    'subtitleRaw' => null,
    'crumbs' => [],
])
{{-- $title / $subtitle são chaves i18n resolvidas via $t; os *Fallback renderizam
     o pt-BR no servidor, antes do Alpine hidratar. `titleRaw`/`subtitleRaw`
     aceitam uma expressão Alpine (ex.: o número da fatura vindo do store). --}}
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" x-data>
    <div>
        @if (count($crumbs))
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="flex flex-wrap items-center gap-1.5 text-sm">
                    @foreach ($crumbs as $i => $crumb)
                        @php($last = $i === count($crumbs) - 1)
                        <li class="flex items-center gap-1.5">
                            @if (! empty($crumb['href']) && ! $last)
                                <a href="{{ $crumb['href'] }}"
                                    class="inline-flex items-center gap-1.5 text-muted transition hover:text-brand-600 dark:hover:text-brand-400">
                                    @if (! empty($crumb['icon']))<x-icon name="{{ $crumb['icon'] }}" :size="15" />@endif
                                    @if (! empty($crumb['key']))
                                        <span data-i18n="{{ $crumb['key'] }}" x-text="$t('{{ $crumb['key'] }}')">{{ $crumb['label'] }}</span>
                                    @else
                                        <span>{{ $crumb['label'] }}</span>
                                    @endif
                                </a>
                            @else
                                <span aria-current="{{ $last ? 'page' : 'false' }}"
                                    class="inline-flex items-center gap-1.5 {{ $last ? 'font-medium text-heading' : 'text-muted' }}">
                                    @if (! empty($crumb['icon']))<x-icon name="{{ $crumb['icon'] }}" :size="15" />@endif
                                    @if (! empty($crumb['key']))
                                        <span data-i18n="{{ $crumb['key'] }}" x-text="$t('{{ $crumb['key'] }}')">{{ $crumb['label'] }}</span>
                                    @elseif (! empty($crumb['expr']))
                                        <span x-text="{{ $crumb['expr'] }}">{{ $crumb['label'] ?? '' }}</span>
                                    @else
                                        <span>{{ $crumb['label'] }}</span>
                                    @endif
                                </span>
                            @endif
                            @unless ($last)
                                <x-icon name="chevron-right" :size="14" class="text-gray-400" />
                            @endunless
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if ($titleRaw)
            <h1 class="text-2xl font-bold text-heading" x-text="{{ $titleRaw }}">{{ $titleFallback }}</h1>
        @else
            <h1 class="text-2xl font-bold text-heading" data-i18n="{{ $title }}" x-text="$t('{{ $title }}')">{{ $titleFallback }}</h1>
        @endif

        @if ($subtitleRaw)
            <p class="mt-1 text-sm text-muted" x-text="{{ $subtitleRaw }}">{{ $subtitleFallback }}</p>
        @elseif ($subtitle)
            <p class="mt-1 text-sm text-muted" data-i18n="{{ $subtitle }}" x-text="$t('{{ $subtitle }}')">{{ $subtitleFallback }}</p>
        @endif
    </div>
    @isset($action)
        <div class="shrink-0">{{ $action }}</div>
    @endisset
</div>
