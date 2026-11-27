<x-layout.blank :pageTitle="$pageTitle ?? null">
    <x-ui.auth-shell title="auth.registerTitle" titleFallback="Criar conta"
        subtitle="auth.registerSubtitle" subtitleFallback="Comece a faturar em minutos, sem planilha.">

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4"
            x-data="{ loading: false }" @submit="loading = true; $store.auth.setUser(null)">
            @csrf

            <div>
                <label class="mb-2 block text-sm font-medium text-heading" data-i18n="auth.name" x-text="$t('auth.name')">Nome</label>
                <input name="name" required value="{{ old('name') }}"
                    class="h-11 w-full rounded-lg border border-themed bg-gray-50 px-3 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-heading" data-i18n="auth.company" x-text="$t('auth.company')">Empresa</label>
                <input name="company" value="{{ old('company') }}"
                    class="h-11 w-full rounded-lg border border-themed bg-gray-50 px-3 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-heading" data-i18n="auth.email" x-text="$t('auth.email')">E-mail</label>
                <input name="email" type="email" required value="{{ old('email') }}"
                    class="h-11 w-full rounded-lg border border-themed bg-gray-50 px-3 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-heading" data-i18n="auth.password" x-text="$t('auth.password')">Senha</label>
                <input name="password" type="password" required minlength="6" placeholder="••••••••"
                    class="h-11 w-full rounded-lg border border-themed bg-gray-50 px-3 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900">
            </div>

            <label class="flex items-center gap-2 text-sm text-body">
                <input type="checkbox" required class="h-4 w-4 rounded border-themed accent-brand-500">
                <span data-i18n="auth.terms" x-text="$t('auth.terms')">Aceito os termos de uso e a política de privacidade.</span>
            </label>

            @if ($errors->any())
                <ul class="rounded-lg bg-error-50 px-4 py-2 text-sm text-error-600 dark:bg-error-500/15 dark:text-error-500">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <button type="submit" :disabled="loading"
                class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600 focus-ring disabled:opacity-60">
                <template x-if="loading">
                    <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                </template>
                <template x-if="!loading">
                    <span class="flex items-center gap-2">
                        <x-icon name="check" :size="18" />
                        <span data-i18n="auth.registerCta" x-text="$t('auth.registerCta')">Criar conta</span>
                    </span>
                </template>
            </button>
        </form>

        <x-slot:footer>
            <span data-i18n="auth.hasAccount" x-text="$t('auth.hasAccount')">Já tem conta?</span>
            <a href="{{ route('login') }}" class="font-medium text-brand-500 hover:text-brand-600"
                data-i18n="auth.loginLink" x-text="$t('auth.loginLink')">Entrar</a>
        </x-slot:footer>
    </x-ui.auth-shell>
</x-layout.blank>
