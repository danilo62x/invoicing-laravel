<x-layout.app :pageTitle="$pageTitle ?? null">
    @php($tabs = [
        ['key' => 'profile', 'labelKey' => 'settings.tabs.profile', 'icon' => 'user'],
        ['key' => 'company', 'labelKey' => 'settings.tabs.company', 'icon' => 'store'],
        ['key' => 'numbering', 'labelKey' => 'settings.tabs.numbering', 'icon' => 'barcode'],
        ['key' => 'defaults', 'labelKey' => 'settings.tabs.defaults', 'icon' => 'percent'],
        ['key' => 'preferences', 'labelKey' => 'settings.tabs.preferences', 'icon' => 'settings'],
    ])
    @php($input = 'h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body focus-ring')
    @php($primaryBtn = 'h-11 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600')

    <div x-data="settingsPage()">
        <x-app.page-header title="settings.title" titleFallback="Configurações"
            subtitle="settings.subtitle" subtitleFallback="Perfil, dados da empresa, numeração, impostos padrão e preferências."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'settings.title', 'label' => 'Configurações'],
            ]" />

        <div class="surface-card rounded-2xl border p-5 md:p-6">
            {{-- Abas --}}
            <div class="flex flex-wrap gap-1 border-b border-themed">
                @foreach ($tabs as $tab)
                    <button type="button" @click="tab = '{{ $tab['key'] }}'"
                        class="-mb-px flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-medium transition"
                        :class="tab === '{{ $tab['key'] }}' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-muted hover:text-heading'">
                        <x-icon name="{{ $tab['icon'] }}" :size="16" />
                        <span data-i18n="{{ $tab['labelKey'] }}" x-text="$t('{{ $tab['labelKey'] }}')"></span>
                    </button>
                @endforeach
            </div>

            {{-- Perfil --}}
            <form class="mt-6 max-w-lg space-y-4" x-show="tab === 'profile'" x-cloak @submit.prevent="saveProfile()">
                <h3 class="font-semibold text-heading" data-i18n="settings.profile.title" x-text="$t('settings.profile.title')">Seus dados</h3>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.profile.name" x-text="$t('settings.profile.name')">Nome</label>
                    <input x-model="profile.name" class="{{ $input }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.profile.email" x-text="$t('settings.profile.email')">E-mail</label>
                    <input type="email" x-model="profile.email" class="{{ $input }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.profile.role" x-text="$t('settings.profile.role')">Função</label>
                    <input disabled :value="$store.auth.user?.role || ''" class="{{ $input }} opacity-60">
                </div>
                <button type="submit" class="{{ $primaryBtn }}" data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
            </form>

            {{-- Empresa --}}
            <form class="mt-6 max-w-2xl space-y-4" x-show="tab === 'company'" x-cloak @submit.prevent="saveCompany()">
                <h3 class="font-semibold text-heading" data-i18n="settings.company.title" x-text="$t('settings.company.title')">Dados da empresa emitente</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.name" x-text="$t('settings.company.name')">Nome fantasia</label>
                        <input x-model="form.name" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.legalName" x-text="$t('settings.company.legalName')">Razão social</label>
                        <input x-model="form.legalName" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.taxId" x-text="$t('settings.company.taxId')">CNPJ</label>
                        <input x-model="form.taxId" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.logoText" x-text="$t('settings.company.logoText')">Sigla do logo</label>
                        <input maxlength="3" x-model="form.logoText" @input="form.logoText = $event.target.value.toUpperCase()" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.email" x-text="$t('settings.company.email')">E-mail</label>
                        <input type="email" x-model="form.email" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.phone" x-text="$t('settings.company.phone')">Telefone</label>
                        <input x-model="form.phone" class="{{ $input }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.company.address" x-text="$t('settings.company.address')">Endereço</label>
                        <input x-model="form.address" class="{{ $input }}">
                    </div>
                </div>
                <button type="submit" class="{{ $primaryBtn }}" data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
            </form>

            {{-- Numeração --}}
            <form class="mt-6 max-w-lg space-y-4" x-show="tab === 'numbering'" x-cloak @submit.prevent="saveNumbering()">
                <h3 class="font-semibold text-heading" data-i18n="settings.numbering.title" x-text="$t('settings.numbering.title')">Numeração das faturas</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.numbering.prefix" x-text="$t('settings.numbering.prefix')">Prefixo</label>
                        <input x-model="form.invoicePrefix" @input="form.invoicePrefix = $event.target.value.toUpperCase()" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.numbering.nextNumber" x-text="$t('settings.numbering.nextNumber')">Próximo número</label>
                        <input type="number" min="1" x-model.number="form.nextNumber"
                            @input="form.nextNumber = Math.max(1, Number($event.target.value) || 1)" class="{{ $input }}">
                    </div>
                </div>
                <div class="rounded-xl border border-dashed border-themed p-4">
                    <p class="text-xs text-muted" data-i18n="settings.numbering.preview" x-text="$t('settings.numbering.preview')">A próxima fatura sairá como</p>
                    <p class="mt-1 text-lg font-bold text-heading" x-text="ivHelpers.nextInvoiceNumber(form)"></p>
                </div>
                <p class="text-xs text-muted" data-i18n="settings.numbering.hint" x-text="$t('settings.numbering.hint')"></p>
                <button type="submit" class="{{ $primaryBtn }}" data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
            </form>

            {{-- Padrões --}}
            <form class="mt-6 max-w-lg space-y-4" x-show="tab === 'defaults'" x-cloak @submit.prevent="saveDefaults()">
                <h3 class="font-semibold text-heading" data-i18n="settings.defaults.title" x-text="$t('settings.defaults.title')">Impostos e condições padrão</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.defaults.taxRate" x-text="$t('settings.defaults.taxRate')">Alíquota padrão do item (%)</label>
                        <input type="number" min="0" max="100" step="0.5" x-model.number="form.defaultTaxRate"
                            @input="form.defaultTaxRate = Math.min(100, Math.max(0, Number($event.target.value) || 0))" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="settings.defaults.termDays" x-text="$t('settings.defaults.termDays')">Prazo padrão de pagamento (dias)</label>
                        <input type="number" min="0" max="180" x-model.number="form.defaultTermDays"
                            @input="form.defaultTermDays = Math.max(0, Number($event.target.value) || 0)" class="{{ $input }}">
                    </div>
                </div>
                <p class="text-xs text-muted" data-i18n="settings.defaults.hint" x-text="$t('settings.defaults.hint')"></p>
                <button type="submit" class="{{ $primaryBtn }}" data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
            </form>

            {{-- Preferências --}}
            <div class="mt-6 max-w-lg space-y-1" x-show="tab === 'preferences'" x-cloak>
                <h3 class="mb-4 font-semibold text-heading" data-i18n="settings.preferences.title" x-text="$t('settings.preferences.title')">Aparência e dados</h3>

                <div class="flex items-center justify-between border-b border-themed py-4">
                    <div class="pr-4">
                        <p class="text-sm font-medium text-heading" data-i18n="settings.preferences.darkMode" x-text="$t('settings.preferences.darkMode')">Tema escuro</p>
                        <p class="text-xs text-muted" data-i18n="settings.preferences.darkModeDesc" x-text="$t('settings.preferences.darkModeDesc')"></p>
                    </div>
                    <x-ui.switch-toggle checked="$store.ui.darkMode" toggle="$store.ui.toggleDarkMode()" />
                </div>

                <div class="flex items-center justify-between border-b border-themed py-4">
                    <div class="pr-4">
                        <p class="text-sm font-medium text-heading" data-i18n="settings.preferences.language" x-text="$t('settings.preferences.language')">Idioma</p>
                        <p class="text-xs text-muted" data-i18n="settings.preferences.languageDesc" x-text="$t('settings.preferences.languageDesc')"></p>
                    </div>
                    <select :value="$store.ui.lang" @change="$store.ui.setLang($event.target.value); $store.ui.notifySuccess($t('settings.saved'))"
                        class="h-10 rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                        <template x-for="lang in $store.ui.languages" :key="lang.code">
                            <option :value="lang.code" :selected="lang.code === $store.ui.lang" x-text="lang.label"></option>
                        </template>
                    </select>
                </div>

                <div class="flex items-center justify-between py-4">
                    <div class="pr-4">
                        <p class="text-sm font-medium text-heading" data-i18n="settings.preferences.resetData" x-text="$t('settings.preferences.resetData')">Restaurar dados de demonstração</p>
                        <p class="text-xs text-muted" data-i18n="settings.preferences.resetDataDesc" x-text="$t('settings.preferences.resetDataDesc')"></p>
                    </div>
                    <button type="button" @click="resetData()"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                        <x-icon name="refresh-cw" :size="16" />
                        <span data-i18n="settings.preferences.resetButton" x-text="$t('settings.preferences.resetButton')">Restaurar</span>
                    </button>
                </div>
            </div>
        </div>

        <p class="mt-4 inline-flex items-center gap-2 text-xs text-muted">
            <x-icon name="info" :size="14" />
            <span data-i18n="auth.demoHint" x-text="$t('auth.demoHint')">Autenticação fictícia: qualquer e-mail e senha entram.</span>
        </p>
    </div>

    @push('scripts')
        <script>
            function settingsPage() {
                return {
                    tab: 'profile',
                    profile: { name: '', email: '' },
                    form: {},

                    init() {
                        const user = this.$store.auth.user;
                        this.profile = { name: (user && user.name) || '', email: (user && user.email) || '' };
                        this.form = { ...this.$store.iv.company };
                    },

                    saveProfile() {
                        this.$store.auth.updateProfile({ name: this.profile.name, email: this.profile.email });
                        this.$store.ui.notifySuccess(this.$t('settings.profile.saved'));
                    },
                    saveCompany() {
                        this.$store.iv.updateCompany({
                            name: this.form.name,
                            legalName: this.form.legalName,
                            taxId: this.form.taxId,
                            address: this.form.address,
                            email: this.form.email,
                            phone: this.form.phone,
                            logoText: this.form.logoText,
                        });
                        this.$store.ui.notifySuccess(this.$t('settings.company.saved'));
                    },
                    saveNumbering() {
                        this.$store.iv.updateCompany({
                            invoicePrefix: this.form.invoicePrefix,
                            nextNumber: this.form.nextNumber,
                        });
                        this.$store.ui.notifySuccess(this.$t('settings.numbering.saved'));
                    },
                    saveDefaults() {
                        this.$store.iv.updateCompany({
                            defaultTaxRate: this.form.defaultTaxRate,
                            defaultTermDays: this.form.defaultTermDays,
                        });
                        this.$store.ui.notifySuccess(this.$t('settings.defaults.saved'));
                    },
                    resetData() {
                        this.$store.iv.reset();
                        this.form = { ...this.$store.iv.company };
                        this.$store.ui.notifySuccess(this.$t('settings.preferences.resetDone'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
