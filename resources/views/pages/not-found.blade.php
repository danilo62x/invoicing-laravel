<x-layout.blank :pageTitle="$pageTitle ?? null">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 text-center"
        style="background-color: var(--tx-body-bg)" x-data>
        <span class="flex h-20 w-20 items-center justify-center rounded-3xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
            <x-icon name="receipt" :size="40" />
        </span>
        <p class="mt-8 text-title-lg font-bold text-heading">404</p>
        <h1 class="mt-2 text-xl font-semibold text-heading" data-i18n="notFound.title" x-text="$t('notFound.title')">Página não encontrada</h1>
        <p class="mt-2 max-w-md text-sm text-muted" data-i18n="notFound.desc" x-text="$t('notFound.desc')">O endereço não existe ou o documento foi removido.</p>

        <template x-if="$store.auth.isAuthenticated">
            <a href="{{ route('dashboard') }}"
                class="mt-8 flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="arrow-right" :size="16" />
                <span data-i18n="notFound.back" x-text="$t('notFound.back')">Voltar ao painel</span>
            </a>
        </template>
        <template x-if="!$store.auth.isAuthenticated">
            <a href="{{ route('home') }}"
                class="mt-8 flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="arrow-right" :size="16" />
                <span data-i18n="notFound.home" x-text="$t('notFound.home')">Ir para a home</span>
            </a>
        </template>
    </div>
</x-layout.blank>
