<div x-data x-show="$store.ui.showCookieBanner" x-transition x-cloak class="no-print fixed inset-x-0 bottom-0 z-[90] p-4">
    <div class="surface-card mx-auto flex max-w-3xl flex-col gap-4 rounded-2xl border p-5 shadow-theme-xl sm:flex-row sm:items-center">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
            <x-icon name="cookie" :size="22" />
        </span>
        <div class="flex-1">
            <p class="text-sm font-semibold text-heading" data-i18n="cookie.title" x-text="$t('cookie.title')">Cookies</p>
            <p class="mt-0.5 text-xs text-muted">
                <span data-i18n="cookie.desc" x-text="$t('cookie.desc')">Usamos cookies para manter você conectado e medir o uso do painel.</span>
                <a href="#" class="font-medium text-brand-500 hover:text-brand-600" data-i18n="cookie.policy" x-text="$t('cookie.policy')">Política de privacidade</a>
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" @click="$store.ui.declineCookies()"
                class="focus-ring rounded-lg border border-themed px-4 py-2 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                data-i18n="cookie.decline" x-text="$t('cookie.decline')">Recusar</button>
            <button type="button" @click="$store.ui.acceptCookies()"
                class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                data-i18n="cookie.accept" x-text="$t('cookie.accept')">Aceitar</button>
        </div>
    </div>
</div>
