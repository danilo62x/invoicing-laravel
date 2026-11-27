<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="clientsPage()">
        <x-app.page-header title="clients.title" titleFallback="Clientes"
            subtitle="clients.subtitle" subtitleFallback="Dados fiscais, condição de pagamento padrão e o extrato de cada um."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'clients.title', 'label' => 'Clientes'],
            ]">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="clients.new" x-text="$t('clients.new')">Novo cliente</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
            <div class="relative w-full lg:max-w-xs">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="16" />
                </span>
                <input x-model="search" :placeholder="$t('common.search')"
                    class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body">
            </div>
        </div>

        <template x-if="rows.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="users" title="clients.empty" titleFallback="Nenhum cliente"
                    description="clients.emptyDesc" descriptionFallback="Cadastre o primeiro cliente para emitir faturas." />
            </div>
        </template>

        <div class="surface-card overflow-hidden rounded-2xl border" x-show="rows.length > 0" x-cloak>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                            <th class="px-5 py-3 font-medium" data-i18n="clients.name" x-text="$t('clients.name')">Nome</th>
                            <th class="px-5 py-3 font-medium" data-i18n="clients.taxId" x-text="$t('clients.taxId')">CNPJ</th>
                            <th class="px-5 py-3 font-medium" data-i18n="clients.email" x-text="$t('clients.email')">E-mail</th>
                            <th class="px-5 py-3 font-medium" data-i18n="clients.paymentTerm" x-text="$t('clients.paymentTerm')">Prazo de pagamento</th>
                            <th class="px-5 py-3 text-right font-medium" data-i18n="clients.open" x-text="$t('clients.open')">Em aberto</th>
                            <th class="px-5 py-3 text-right font-medium" data-i18n="common.actions" x-text="$t('common.actions')">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        <template x-for="client in rows" :key="client.id">
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                                <td class="px-5 py-3">
                                    <button type="button" @click="statementId = client.id"
                                        class="text-left font-medium text-heading hover:text-brand-600" x-text="client.name"></button>
                                    <p class="text-xs text-muted" x-text="client.legalName"></p>
                                </td>
                                <td class="px-5 py-3 text-muted" x-text="client.taxId"></td>
                                <td class="px-5 py-3 text-muted" x-text="client.email"></td>
                                <td class="px-5 py-3 text-muted" x-text="client.paymentTermDays + ' ' + $t('clients.days')"></td>
                                <td class="px-5 py-3 text-right">
                                    <span :class="summaryFor(client.id).overdue > 0 ? 'font-medium text-error-500' : 'text-heading'"
                                        x-text="$currency(summaryFor(client.id).open)"></span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" :title="$t('clients.viewStatement')" @click="statementId = client.id"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                            <x-icon name="list" :size="15" />
                                        </button>
                                        <button type="button" :title="$t('common.edit')" @click="openEdit(client)"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                            <x-icon name="edit" :size="15" />
                                        </button>
                                        <button type="button" :title="$t('common.remove')" @click="remove(client.id)"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-error-500">
                                            <x-icon name="trash" :size="15" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Cadastro --}}
        <x-ui.modal show="draft" close="draft = null" size="lg">
            <x-slot:title>
                <span x-text="draft && draft.id ? $t('common.edit') : $t('clients.new')"></span>
            </x-slot:title>

            <template x-if="draft">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.name" x-text="$t('clients.name')">Nome</label>
                        <input x-model="draft.name" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.legalName" x-text="$t('clients.legalName')">Razão social</label>
                        <input x-model="draft.legalName" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.taxId" x-text="$t('clients.taxId')">CNPJ</label>
                        <input x-model="draft.taxId" placeholder="00.000.000/0001-00"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            x-text="$t('clients.paymentTerm') + ' (' + $t('clients.days') + ')'">Prazo de pagamento (dias)</label>
                        <input type="number" min="0" max="180" x-model.number="draft.paymentTermDays"
                            @input="draft.paymentTermDays = Math.max(0, Number($event.target.value) || 0)"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.email" x-text="$t('clients.email')">E-mail</label>
                        <input type="email" x-model="draft.email" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.phone" x-text="$t('clients.phone')">Telefone</label>
                        <input x-model="draft.phone" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.address" x-text="$t('clients.address')">Endereço</label>
                        <input x-model="draft.address" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="clients.notes" x-text="$t('clients.notes')">Observações</label>
                        <textarea rows="3" x-model="draft.notes"
                            class="w-full rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body focus-ring"></textarea>
                    </div>
                </div>
            </template>

            <x-slot:footer>
                <button type="button" @click="draft = null"
                    class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    data-i18n="common.cancel" x-text="$t('common.cancel')">Cancelar</button>
                <button type="button" @click="save()"
                    class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                    data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Extrato --}}
        <x-ui.drawer show="statementClient" close="statementId = null" width="max-w-lg">
            <x-slot:title><span x-text="statementClient ? statementClient.name : ''"></span></x-slot:title>
            <x-slot:subtitle><span x-text="statementClient ? statementClient.legalName : ''"></span></x-slot:subtitle>

            <template x-if="statementClient">
                <div class="space-y-6">
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl border border-themed p-3">
                            <dt class="text-xs text-muted" data-i18n="clients.billed" x-text="$t('clients.billed')">Faturado</dt>
                            <dd class="mt-1 font-semibold text-heading" x-text="$currency(statement.billed)"></dd>
                        </div>
                        <div class="rounded-xl border border-themed p-3">
                            <dt class="text-xs text-muted" data-i18n="clients.received" x-text="$t('clients.received')">Recebido</dt>
                            <dd class="mt-1 font-semibold text-success-600" x-text="$currency(statement.received)"></dd>
                        </div>
                        <div class="rounded-xl border border-themed p-3">
                            <dt class="text-xs text-muted" data-i18n="clients.open" x-text="$t('clients.open')">Em aberto</dt>
                            <dd class="mt-1 font-semibold text-brand-600" x-text="$currency(statement.open)"></dd>
                        </div>
                        <div class="rounded-xl border border-themed p-3">
                            <dt class="text-xs text-muted" data-i18n="clients.overdue" x-text="$t('clients.overdue')">Vencido</dt>
                            <dd class="mt-1 font-semibold text-error-500" x-text="$currency(statement.overdue)"></dd>
                        </div>
                    </dl>

                    <div class="rounded-xl border border-themed p-4 text-xs text-muted">
                        <p x-text="$t('clients.taxId') + ': ' + statementClient.taxId"></p>
                        <p class="mt-1" x-text="statementClient.address"></p>
                        <p class="mt-1" x-text="statementClient.email + ' · ' + statementClient.phone"></p>
                        <p class="mt-1" x-text="$t('clients.paymentTerm') + ': ' + statementClient.paymentTermDays + ' ' + $t('clients.days')"></p>
                        <template x-if="statementClient.notes">
                            <p class="mt-2 italic" x-text="statementClient.notes"></p>
                        </template>
                    </div>

                    <div>
                        <div class="flex items-baseline justify-between gap-3">
                            <h3 class="text-sm font-semibold text-heading" data-i18n="clients.statement" x-text="$t('clients.statement')">Extrato</h3>
                            <span class="text-xs text-muted" x-text="$t('clients.invoiceCount', { count: statement.invoices.length })"></span>
                        </div>
                        <template x-if="statement.invoices.length === 0">
                            <p class="mt-3 text-sm text-muted" data-i18n="clients.noInvoices" x-text="$t('clients.noInvoices')">Este cliente ainda não tem faturas.</p>
                        </template>
                        <ul class="mt-3 divide-y divide-[color:var(--tx-border)]" x-show="statement.invoices.length > 0">
                            <template x-for="inv in statement.invoices" :key="inv.id">
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <a :href="`/app/faturas/${inv.id}`" class="text-sm font-medium text-heading hover:text-brand-600" x-text="inv.number"></a>
                                        <p class="text-xs text-muted" x-text="$date(inv.issuedAt)"></p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-3">
                                        <x-iv.invoice-pill status="ivHelpers.effectiveStatus(inv)" />
                                        <div class="text-right">
                                            <p class="text-sm font-medium text-heading" x-text="$currency(ivHelpers.invoiceTotal(inv))"></p>
                                            <template x-if="ivHelpers.invoiceBalance(inv) > 0 && inv.status === 'enviada'">
                                                <p class="text-xs text-muted" x-text="$currency(ivHelpers.invoiceBalance(inv))"></p>
                                            </template>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </template>
        </x-ui.drawer>
    </div>

    @push('scripts')
        <script>
            const IV_EMPTY_CLIENT = {
                id: null,
                name: '',
                legalName: '',
                taxId: '',
                email: '',
                phone: '',
                address: '',
                paymentTermDays: 15,
                notes: '',
            };

            function clientsPage() {
                return {
                    search: '',
                    draft: null,
                    statementId: null,

                    get rows() {
                        const term = this.search.trim().toLowerCase();
                        if (!term) return this.$store.iv.clients;
                        return this.$store.iv.clients.filter((c) =>
                            `${c.name} ${c.legalName} ${c.taxId} ${c.email}`.toLowerCase().includes(term)
                        );
                    },
                    get statementClient() {
                        return this.statementId ? this.$store.iv.clientById(this.statementId) : null;
                    },
                    get statement() {
                        return window.ivHelpers.clientStatement(
                            this.$store.iv.invoices,
                            this.statementId || 0
                        );
                    },

                    summaryFor(clientId) {
                        return window.ivHelpers.clientStatement(this.$store.iv.invoices, clientId);
                    },
                    openNew() {
                        this.draft = { ...IV_EMPTY_CLIENT };
                    },
                    openEdit(client) {
                        this.draft = { ...client };
                    },
                    save() {
                        if (!this.draft || !this.draft.name.trim()) return;
                        const { id, ...data } = this.draft;
                        if (id) {
                            this.$store.iv.updateClient(id, data);
                            this.$store.ui.notifySuccess(this.$t('clients.saved'));
                        } else {
                            this.$store.iv.addClient(data);
                            this.$store.ui.notifySuccess(this.$t('clients.created'));
                        }
                        this.draft = null;
                    },
                    remove(id) {
                        if (!window.confirm(this.$t('clients.confirmDelete'))) return;
                        this.$store.iv.removeClient(id);
                        this.$store.ui.notifySuccess(this.$t('clients.deleted'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
