<x-layout.blank :pageTitle="$pageTitle ?? null">
    <x-ui.auth-shell title="auth.loginTitle" titleFallback="Entrar no painel"
        subtitle="auth.loginSubtitle" subtitleFallback="Acesse as faturas, os recebimentos e os relatórios da sua empresa.">

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-5"
            x-data="{ showPassword: false, remember: true, loading: false }"
            @submit="loading = true; $store.auth.setUser(null)">
            @csrf
            <input type="hidden" name="redirect" value="{{ request()->query('redirect', '') }}">

            <div>
                <label class="mb-2 block text-sm font-medium text-heading" for="email"
                    data-i18n="auth.email" x-text="$t('auth.email')">E-mail</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                        <x-icon name="mail" :size="18" />
                    </span>
                    <input id="email" name="email" type="email" required value="{{ old('email', \App\Support\MockUsers::DEMO_EMAIL) }}"
                        placeholder="voce@empresa.com"
                        class="h-11 w-full rounded-lg border border-themed bg-gray-50 pl-10 pr-3 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900">
                </div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-heading" for="password"
                    data-i18n="auth.password" x-text="$t('auth.password')">Senha</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                        <x-icon name="lock" :size="18" />
                    </span>
                    <input id="password" name="password" required value="{{ \App\Support\MockUsers::DEMO_PASSWORD }}"
                        :type="showPassword ? 'text' : 'password'" placeholder="••••••••"
                        class="h-11 w-full rounded-lg border border-themed bg-gray-50 pl-10 pr-10 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900">
                    <button type="button" @click="showPassword = !showPassword"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <template x-if="showPassword"><x-icon name="eye-off" :size="18" /></template>
                        <template x-if="!showPassword"><x-icon name="eye" :size="18" /></template>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-body">
                    <input type="checkbox" x-model="remember" class="h-4 w-4 rounded border-themed accent-brand-500">
                    <span data-i18n="auth.remember" x-text="$t('auth.remember')">Manter conectado</span>
                </label>
                <span class="font-medium text-brand-500" data-i18n="auth.forgot" x-text="$t('auth.forgot')">Esqueci a senha</span>
            </div>

            <button type="submit" :disabled="loading"
                class="flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus-ring disabled:cursor-not-allowed disabled:opacity-60">
                <template x-if="loading">
                    <span class="flex items-center gap-2">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                        <span data-i18n="auth.loggingIn" x-text="$t('auth.loggingIn')">Entrando…</span>
                    </span>
                </template>
                <template x-if="!loading">
                    <span data-i18n="auth.loginCta" x-text="$t('auth.loginCta')">Entrar</span>
                </template>
            </button>

            @if ($errors->any())
                <p class="rounded-lg bg-error-50 px-4 py-2 text-center text-sm text-error-600 dark:bg-error-500/15 dark:text-error-500"
                    data-i18n="auth.loginError" x-text="$t('auth.loginError')">Informe e-mail e senha.</p>
            @endif
        </form>

        <div class="mt-6 rounded-lg border border-dashed border-themed bg-gray-50/60 p-3 text-xs text-muted dark:bg-gray-900/40" x-data>
            <p class="font-medium text-body" data-i18n="auth.demoTitle" x-text="$t('auth.demoTitle')">Conta de demonstração</p>
            <p>{{ \App\Support\MockUsers::DEMO_EMAIL }} / {{ \App\Support\MockUsers::DEMO_PASSWORD }}</p>
            <p class="mt-0.5" data-i18n="auth.demoHint" x-text="$t('auth.demoHint')">Autenticação fictícia: qualquer e-mail e senha entram.</p>
        </div>

        <x-slot:footer>
            <span data-i18n="auth.noAccount" x-text="$t('auth.noAccount')">Ainda não tem conta?</span>
            <a href="{{ route('register') }}" class="font-medium text-brand-500 hover:text-brand-600"
                data-i18n="auth.registerCta" x-text="$t('auth.registerCta')">Criar conta</a>
        </x-slot:footer>
    </x-ui.auth-shell>
</x-layout.blank>
