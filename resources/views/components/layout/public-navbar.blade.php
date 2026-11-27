@php($links = [
    ['route' => 'features', 'pattern' => 'features', 'key' => 'nav.features', 'label' => 'Recursos'],
    ['route' => 'pricing', 'pattern' => 'pricing', 'key' => 'nav.pricing', 'label' => 'Preços'],
    ['route' => 'about', 'pattern' => 'about', 'key' => 'nav.about', 'label' => 'Sobre'],
    ['route' => 'contact', 'pattern' => 'contact', 'key' => 'nav.contact', 'label' => 'Contato'],
])
<header
    x-data="{ scrolled: false, mobileOpen: false }"
    @scroll.window="scrolled = window.scrollY > 8"
    x-init="scrolled = window.scrollY > 8"
    class="no-print sticky top-0 z-40 border-b transition-colors"
    :class="scrolled ? 'surface-header border-themed backdrop-blur' : 'border-transparent bg-transparent'">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white shadow-theme-md">
                <x-icon name="receipt" :size="18" />
            </span>
            <span class="text-lg font-bold text-heading" data-i18n="brand" x-text="$t('brand')">Conta Certa</span>
        </a>

        <nav class="ml-6 hidden items-center gap-1 lg:flex">
            @foreach ($links as $l)
                <a href="{{ route($l['route']) }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs($l['pattern']) ? 'text-brand-600 dark:text-brand-400' : 'text-body hover:text-heading' }}"
                    data-i18n="{{ $l['key'] }}" x-text="$t('{{ $l['key'] }}')">{{ $l['label'] }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            <button type="button" @click="$store.ui.toggleDarkMode()" :aria-label="$t('common.theme')"
                class="flex h-10 w-10 items-center justify-center rounded-full border border-themed text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                <template x-if="$store.ui.darkMode"><x-icon name="sun" :size="18" /></template>
                <template x-if="!$store.ui.darkMode"><x-icon name="moon" :size="18" /></template>
            </button>
            <x-ui.language-switcher />

            <template x-if="$store.auth.isAuthenticated">
                <a href="{{ route('dashboard') }}"
                    class="hidden h-10 items-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 sm:flex"
                    data-i18n="nav.dashboard" x-text="$t('nav.dashboard')">Painel</a>
            </template>
            <template x-if="!$store.auth.isAuthenticated">
                <a href="{{ route('login') }}"
                    class="hidden h-10 items-center rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800 sm:flex"
                    data-i18n="nav.login" x-text="$t('nav.login')">Entrar</a>
            </template>
            <template x-if="!$store.auth.isAuthenticated">
                <a href="{{ route('register') }}"
                    class="hidden h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 sm:flex">
                    <x-icon name="rocket" :size="16" />
                    <span data-i18n="nav.trial" x-text="$t('nav.trial')">Testar grátis</span>
                </a>
            </template>

            <button type="button" @click="mobileOpen = !mobileOpen"
                class="flex h-10 w-10 items-center justify-center rounded-lg text-body lg:hidden" aria-label="Menu">
                <template x-if="mobileOpen"><x-icon name="x" :size="22" /></template>
                <template x-if="!mobileOpen"><x-icon name="menu" :size="22" /></template>
            </button>
        </div>
    </div>

    <div x-show="mobileOpen" x-transition x-cloak class="surface-card border-t border-themed lg:hidden">
        <nav class="flex flex-col gap-1 px-4 py-4 sm:px-6">
            @foreach ($links as $l)
                <a href="{{ route($l['route']) }}" @click="mobileOpen = false"
                    class="rounded-lg px-3 py-2.5 text-sm font-medium text-body hover:bg-gray-50 dark:hover:bg-gray-800"
                    data-i18n="{{ $l['key'] }}" x-text="$t('{{ $l['key'] }}')">{{ $l['label'] }}</a>
            @endforeach
            <div class="mt-2 flex flex-col gap-2 border-t border-themed pt-3">
                <template x-if="$store.auth.isAuthenticated">
                    <a href="{{ route('dashboard') }}" @click="mobileOpen = false"
                        class="flex h-11 items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white"
                        data-i18n="nav.dashboard" x-text="$t('nav.dashboard')">Painel</a>
                </template>
                <template x-if="!$store.auth.isAuthenticated">
                    <a href="{{ route('login') }}" @click="mobileOpen = false"
                        class="flex h-11 items-center justify-center rounded-lg border border-themed text-sm font-medium text-body"
                        data-i18n="nav.login" x-text="$t('nav.login')">Entrar</a>
                </template>
                <template x-if="!$store.auth.isAuthenticated">
                    <a href="{{ route('register') }}" @click="mobileOpen = false"
                        class="flex h-11 items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white"
                        data-i18n="nav.trial" x-text="$t('nav.trial')">Testar grátis</a>
                </template>
            </div>
        </nav>
    </div>
</header>
