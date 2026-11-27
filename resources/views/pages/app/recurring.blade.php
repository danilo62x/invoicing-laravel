<x-layout.app :pageTitle="$pageTitle ?? null">
    @php($cycles = ['mensal', 'trimestral', 'semestral', 'anual'])

    <div x-data="recurringPage()">
        <x-app.page-header title="recurring.title" titleFallback="Recorrentes"
            subtitle="recurring.subtitle" subtitleFallback="Assinaturas ativas, próxima emissão e as faturas já geradas."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'recurring.title', 'label' => 'Recorrentes'],
            ]">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="recurring.new" x-text="$t('recurring.new')">Nova assinatura</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-iv.kpi-card title="recurring.mrr" titleFallback="Receita recorrente mensal"
                value="$currency(mrr)" icon="refresh-cw" accent="brand" />
            <x-iv.kpi-card title="recurring.arr" titleFallback="Receita recorrente anual"
                value="$currency(arr)" icon="trending-up" accent="success" />
            <x-iv.kpi-card title="recurring.activeCount" titleFallback="Assinaturas ativas"
                value="activeCount" icon="check-circle" accent="info" />
        </div>

        <template x-if="$store.iv.recurrings.length === 0">
            <div class="surface-card mt-6 rounded-2xl border">
                <x-ui.empty-state icon="refresh-cw" title="recurring.empty" titleFallback="Nenhuma assinatura"
                    description="recurring.emptyDesc" descriptionFallback="Cadastre um contrato recorrente para automatizar a cobrança.">
                    <x-slot:action>
                        <button type="button" @click="openNew()"
                            class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                            <x-icon name="plus" :size="16" />
                            <span data-i18n="recurring.new" x-text="$t('recurring.new')">Nova assinatura</span>
                        </button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        </template>

        <div class="mt-6 grid gap-6 lg:grid-cols-2" x-show="$store.iv.recurrings.length > 0" x-cloak>
            <template x-for="row in $store.iv.recurrings" :key="row.id">
                <div class="surface-card rounded-2xl border p-5 md:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-heading" x-text="$store.iv.clientName(row.clientId)"></h2>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <x-iv.cycle-pill cycle="row.cycle" />
                                <x-iv.active-pill active="row.active" />
                            </div>
                        </div>
                        <span :title="$t(row.active ? 'recurring.pause' : 'recurring.resume')">
                            <x-ui.switch-toggle checked="row.active"
                                toggle="$store.iv.toggleRecurringActive(row.id); $store.ui.notifySuccess($t('settings.saved'))" />
                        </span>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-muted" data-i18n="recurring.value" x-text="$t('recurring.value')">Valor por ciclo</dt>
                            <dd class="mt-1 font-semibold text-heading"
                                x-text="$currency(ivHelpers.invoiceTotal({ items: row.items, discount: 0, discountKind: 'valor' }))"></dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted" data-i18n="recurring.nextIssue" x-text="$t('recurring.nextIssue')">Próxima emissão</dt>
                            <dd class="mt-1 font-semibold text-heading" x-text="$date(row.nextIssueAt)"></dd>
                        </div>
                    </dl>

                    <ul class="mt-4 space-y-1.5 border-t border-themed pt-4 text-sm text-muted">
                        <template x-for="(item, index) in row.items" :key="index">
                            <li class="flex justify-between gap-3">
                                <span class="truncate" x-text="item.quantity + '× ' + item.description"></span>
                                <span class="shrink-0" x-text="item.taxRate + '%'"></span>
                            </li>
                        </template>
                    </ul>

                    <div class="mt-4 border-t border-themed pt-4">
                        <p class="text-xs font-medium text-muted" data-i18n="recurring.generatedInvoices" x-text="$t('recurring.generatedInvoices')">Faturas geradas</p>
                        <template x-if="generatedFor(row).length === 0">
                            <p class="mt-2 text-xs text-muted" data-i18n="recurring.noGenerated" x-text="$t('recurring.noGenerated')">Nenhuma fatura gerada ainda</p>
                        </template>
                        <div class="mt-2 flex flex-wrap gap-2" x-show="generatedFor(row).length > 0">
                            <template x-for="inv in generatedFor(row)" :key="inv.id">
                                <a :href="`/app/faturas/${inv.id}`"
                                    class="rounded-full border border-themed px-2.5 py-1 text-xs font-medium text-muted transition hover:text-brand-600"
                                    x-text="inv.number"></a>
                            </template>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <button type="button" @click="generate(row.id)"
                            class="inline-flex h-9 items-center gap-2 rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-icon name="receipt" :size="15" />
                            <span data-i18n="recurring.generate" x-text="$t('recurring.generate')">Gerar fatura</span>
                        </button>
                        <button type="button" @click="openEdit(row)"
                            class="inline-flex h-9 items-center gap-2 rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-icon name="edit" :size="15" />
                            <span data-i18n="common.edit" x-text="$t('common.edit')">Editar</span>
                        </button>
                        <button type="button" @click="remove(row.id)"
                            class="inline-flex h-9 items-center gap-2 rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 hover:text-error-500 dark:hover:bg-gray-800">
                            <x-icon name="trash" :size="15" />
                            <span data-i18n="common.remove" x-text="$t('common.remove')">Remover</span>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Cadastro / edição --}}
        <x-ui.modal show="draft" close="draft = null" size="xl">
            <x-slot:title>
                <span x-text="draft && draft.id ? $t('common.edit') : $t('recurring.new')"></span>
            </x-slot:title>

            <template x-if="draft">
                <div class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="editor.client" x-text="$t('editor.client')">Cliente</label>
                            <select x-model.number="draft.clientId"
                                class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                                <template x-for="c in $store.iv.clients" :key="c.id">
                                    <option :value="c.id" x-text="c.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="recurring.cycle" x-text="$t('recurring.cycle')">Ciclo</label>
                            <select x-model="draft.cycle"
                                class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                                @foreach ($cycles as $c)
                                    <option value="{{ $c }}" x-text="$t('cycles.{{ $c }}')"></option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="recurring.nextIssue" x-text="$t('recurring.nextIssue')">Próxima emissão</label>
                            <input type="date" x-model="draft.nextIssueAt"
                                class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                        </div>
                    </div>

                    <x-iv.items-editor doc="draft" defaultTaxRate="$store.iv.company.defaultTaxRate" :withDiscount="false" />

                    <label class="flex items-center gap-3 text-sm text-body">
                        <x-ui.switch-toggle checked="draft.active" toggle="draft.active = !draft.active" />
                        <span data-i18n="recurring.active" x-text="$t('recurring.active')">Ativa</span>
                    </label>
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
    </div>

    @push('scripts')
        <script>
            function recurringPage() {
                return {
                    draft: null,

                    get mrr() {
                        return window.ivHelpers.round2(
                            this.$store.iv.recurrings
                                .filter((r) => r.active)
                                .reduce((sum, r) => sum + window.ivHelpers.monthlyRecurringRevenue(r.items, r.cycle), 0)
                        );
                    },
                    get arr() {
                        return window.ivHelpers.round2(
                            this.$store.iv.recurrings
                                .filter((r) => r.active)
                                .reduce((sum, r) => sum + window.ivHelpers.recurringAnnualValue(r.items, r.cycle), 0)
                        );
                    },
                    get activeCount() {
                        return this.$store.iv.recurrings.filter((r) => r.active).length;
                    },

                    generatedFor(row) {
                        return this.$store.iv.invoices.filter((inv) => row.generatedInvoiceIds.includes(inv.id));
                    },

                    openNew() {
                        const next = new Date();
                        next.setMonth(next.getMonth() + 1);
                        this.draft = {
                            id: null,
                            clientId: this.$store.iv.clients.length ? this.$store.iv.clients[0].id : 0,
                            cycle: 'mensal',
                            nextIssueAt: next.toISOString().slice(0, 10),
                            active: true,
                            items: [
                                {
                                    description: '',
                                    quantity: 1,
                                    unitPrice: 0,
                                    taxRate: this.$store.iv.company.defaultTaxRate,
                                },
                            ],
                            discount: 0,
                            discountKind: 'valor',
                        };
                    },
                    openEdit(row) {
                        this.draft = {
                            id: row.id,
                            clientId: row.clientId,
                            cycle: row.cycle,
                            nextIssueAt: row.nextIssueAt.slice(0, 10),
                            active: row.active,
                            items: row.items.map((it) => ({ ...it })),
                            discount: 0,
                            discountKind: 'valor',
                        };
                    },
                    save() {
                        if (!this.draft) return;
                        const payload = {
                            clientId: this.draft.clientId,
                            cycle: this.draft.cycle,
                            nextIssueAt: new Date(this.draft.nextIssueAt + 'T12:00:00').toISOString(),
                            active: this.draft.active,
                            items: this.draft.items.map((it) => ({ ...it })),
                        };
                        if (this.draft.id) this.$store.iv.updateRecurring(this.draft.id, payload);
                        else this.$store.iv.addRecurring(payload);
                        this.$store.ui.notifySuccess(this.$t('settings.saved'));
                        this.draft = null;
                    },
                    generate(id) {
                        const invoice = this.$store.iv.generateInvoiceFromRecurring(id);
                        if (invoice) this.$store.ui.notifySuccess(this.$t('recurring.generated', { number: invoice.number }));
                    },
                    remove(id) {
                        if (!window.confirm(this.$t('recurring.confirmDelete'))) return;
                        this.$store.iv.removeRecurring(id);
                        this.$store.ui.notifySuccess(this.$t('recurring.deleted'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
