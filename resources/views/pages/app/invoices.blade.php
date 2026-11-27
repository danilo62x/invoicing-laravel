<x-layout.app :pageTitle="$pageTitle ?? null">
    @php($statuses = ['rascunho', 'enviada', 'paga', 'vencida', 'cancelada'])

    <div x-data="invoicesPage()">
        <x-app.page-header title="invoices.title" titleFallback="Faturas"
            subtitle="invoices.subtitle" subtitleFallback="Emita, envie, receba e acompanhe o saldo de cada documento."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'invoices.title', 'label' => 'Faturas'],
            ]">
            <x-slot:action>
                <button type="button" @click="$store.editor.startInvoice($store.iv.company)"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="invoices.new" x-text="$t('invoices.new')">Nova fatura</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        {{-- Resumo do filtro --}}
        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-brand-500 dark:bg-gray-800">
                    <x-icon name="receipt" :size="18" />
                </span>
                <div>
                    <p class="text-xs text-muted" data-i18n="invoices.summaryOpen" x-text="$t('invoices.summaryOpen')">Em aberto</p>
                    <p class="text-base font-semibold text-heading" x-text="$currency(ivHelpers.receivable(rows))"></p>
                </div>
            </div>
            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-error-500 dark:bg-gray-800">
                    <x-icon name="alert-triangle" :size="18" />
                </span>
                <div>
                    <p class="text-xs text-muted" data-i18n="invoices.summaryOverdue" x-text="$t('invoices.summaryOverdue')">Vencido</p>
                    <p class="text-base font-semibold text-heading" x-text="$currency(ivHelpers.overdueTotal(rows))"></p>
                </div>
            </div>
            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-success-600 dark:bg-gray-800">
                    <x-icon name="check-circle" :size="18" />
                </span>
                <div>
                    <p class="text-xs text-muted" data-i18n="invoices.summaryPaid" x-text="$t('invoices.summaryPaid')">Recebido</p>
                    <p class="text-base font-semibold text-heading" x-text="$currency(summaryPaid)"></p>
                </div>
            </div>
        </div>

        {{-- Chips por status (o `vencida` é derivado, nunca gravado) --}}
        <div class="mb-4 flex flex-wrap gap-2">
            <button type="button" @click="status = 'todas'; page = 1"
                class="rounded-full border px-3 py-1.5 text-xs font-medium transition"
                :class="status === 'todas' ? 'border-brand-500 bg-brand-500 text-white' : 'border-themed text-muted hover:text-heading'"
                x-text="$t('invoices.allStatuses') + ' · ' + $store.iv.invoices.length"></button>
            @foreach ($statuses as $s)
                <button type="button" @click="status = '{{ $s }}'; page = 1"
                    class="rounded-full border px-3 py-1.5 text-xs font-medium transition"
                    :class="status === '{{ $s }}' ? 'border-brand-500 bg-brand-500 text-white' : 'border-themed text-muted hover:text-heading'"
                    x-text="$t('invoiceStatuses.{{ $s }}') + ' · ' + counts.{{ $s }}"></button>
            @endforeach
        </div>

        {{-- Filtros --}}
        <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
            <div class="relative w-full lg:max-w-xs">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="16" />
                </span>
                <input x-model="search" @input="page = 1" :placeholder="$t('invoices.searchPlaceholder')"
                    class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body">
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm text-muted">
                    <span class="whitespace-nowrap" data-i18n="invoices.filterClient" x-text="$t('invoices.filterClient')">Cliente</span>
                    <select x-model="clientId" @change="page = 1"
                        class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                        <option value="todos" x-text="$t('invoices.allClients')"></option>
                        <template x-for="c in $store.iv.clients" :key="c.id">
                            <option :value="c.id" x-text="c.name"></option>
                        </template>
                    </select>
                </label>
                <label class="flex items-center gap-2 text-sm text-muted">
                    <span data-i18n="invoices.filterFrom" x-text="$t('invoices.filterFrom')">De</span>
                    <input type="date" x-model="from" @change="page = 1"
                        class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                </label>
                <label class="flex items-center gap-2 text-sm text-muted">
                    <span data-i18n="invoices.filterTo" x-text="$t('invoices.filterTo')">Até</span>
                    <input type="date" x-model="to" @change="page = 1"
                        class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                </label>
            </div>
        </div>

        <template x-if="rows.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="receipt" title="invoices.empty" titleFallback="Nenhuma fatura encontrada"
                    description="invoices.emptyDesc" descriptionFallback="Ajuste os filtros ou emita a primeira fatura do período.">
                    <x-slot:action>
                        <button type="button" @click="$store.editor.startInvoice($store.iv.company)"
                            class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                            <x-icon name="plus" :size="16" />
                            <span data-i18n="invoices.new" x-text="$t('invoices.new')">Nova fatura</span>
                        </button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        </template>

        <div x-show="rows.length > 0" x-cloak>
            <div class="surface-card overflow-hidden rounded-2xl border">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[920px] text-sm">
                        <thead>
                            <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                                <th class="px-5 py-3 font-medium" data-i18n="invoices.number" x-text="$t('invoices.number')">Número</th>
                                <th class="px-5 py-3 font-medium" data-i18n="invoices.client" x-text="$t('invoices.client')">Cliente</th>
                                <th class="px-5 py-3 font-medium" data-i18n="invoices.issuedAt" x-text="$t('invoices.issuedAt')">Emissão</th>
                                <th class="px-5 py-3 font-medium" data-i18n="invoices.dueAt" x-text="$t('invoices.dueAt')">Vencimento</th>
                                <th class="px-5 py-3 font-medium" data-i18n="common.status" x-text="$t('common.status')">Status</th>
                                <th class="px-5 py-3 text-right font-medium" data-i18n="invoices.total" x-text="$t('invoices.total')">Total</th>
                                <th class="px-5 py-3 text-right font-medium" data-i18n="invoices.balance" x-text="$t('invoices.balance')">Saldo</th>
                                <th class="px-5 py-3 text-right font-medium" data-i18n="common.actions" x-text="$t('common.actions')">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[color:var(--tx-border)]">
                            <template x-for="inv in pageRows" :key="inv.id">
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                                    <td class="px-5 py-3">
                                        <a :href="`/app/faturas/${inv.id}`" class="font-medium text-heading hover:text-brand-600" x-text="inv.number"></a>
                                    </td>
                                    <td class="px-5 py-3 text-body" x-text="$store.iv.clientName(inv.clientId)"></td>
                                    <td class="px-5 py-3 text-muted" x-text="$date(inv.issuedAt)"></td>
                                    <td class="px-5 py-3" :class="ivHelpers.isOverdue(inv) ? 'font-medium text-error-500' : 'text-muted'"
                                        x-text="$date(inv.dueAt)"></td>
                                    <td class="px-5 py-3">
                                        <x-iv.invoice-pill status="ivHelpers.effectiveStatus(inv)" />
                                    </td>
                                    <td class="px-5 py-3 text-right font-medium text-heading" x-text="$currency(ivHelpers.invoiceTotal(inv))"></td>
                                    <td class="px-5 py-3 text-right">
                                        <span :class="ivHelpers.invoiceBalance(inv) > 0 ? 'font-medium text-heading' : 'text-muted'"
                                            x-text="$currency(ivHelpers.invoiceBalance(inv))"></span>
                                        <template x-if="inv.payments.length > 0 && ivHelpers.invoiceBalance(inv) > 0">
                                            <p class="text-xs text-warning-600 dark:text-warning-500"
                                                x-text="$currency(ivHelpers.invoicePaid(inv)) + ' ' + $t('document.paid').toLowerCase()"></p>
                                        </template>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a :href="`/app/faturas/${inv.id}`" :title="$t('invoices.view')"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                <x-icon name="eye" :size="15" />
                                            </a>
                                            <template x-if="inv.status === 'rascunho'">
                                                <button type="button" :title="$t('invoices.send')"
                                                    @click="$store.iv.sendInvoice(inv.id); $store.ui.notifySuccess($t('invoices.sent'))"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                    <x-icon name="mail" :size="15" />
                                                </button>
                                            </template>
                                            <template x-if="inv.status === 'enviada'">
                                                <button type="button" :title="$t('invoiceDetail.registerPayment')"
                                                    @click="$dispatch('open-payment', inv.id)"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                    <x-icon name="banknote" :size="15" />
                                                </button>
                                            </template>
                                            <template x-if="inv.status === 'enviada'">
                                                <button type="button" :title="$t('invoices.markPaid')"
                                                    @click="$store.iv.markPaid(inv.id); $store.ui.notifySuccess($t('invoices.paid'))"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                    <x-icon name="check-circle" :size="15" />
                                                </button>
                                            </template>
                                            <template x-if="inv.status === 'rascunho'">
                                                <button type="button" :title="$t('common.edit')" @click="$store.editor.editInvoice(inv)"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                    <x-icon name="edit" :size="15" />
                                                </button>
                                            </template>
                                            <button type="button" :title="$t('invoices.duplicate')" @click="duplicate(inv.id)"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                <x-icon name="copy" :size="15" />
                                            </button>
                                            <template x-if="inv.status !== 'cancelada' && inv.status !== 'paga'">
                                                <button type="button" :title="$t('invoices.cancelInvoice')"
                                                    @click="$store.iv.cancelInvoice(inv.id); $store.ui.notifySuccess($t('invoices.cancelled'))"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-error-500">
                                                    <x-icon name="x" :size="15" />
                                                </button>
                                            </template>
                                            <template x-if="inv.status === 'rascunho'">
                                                <button type="button" :title="$t('common.delete')" @click="remove(inv.id)"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-error-500">
                                                    <x-icon name="trash" :size="15" />
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-themed px-5 py-3 text-xs text-muted">
                    <span x-text="$t('invoices.count', { count: rows.length })"></span>
                </div>
            </div>

            {{-- Paginação --}}
            <nav class="mt-6 flex items-center justify-center gap-2" aria-label="Pagination" x-show="totalPages > 1">
                <button type="button" @click="page = Math.max(1, current - 1)" :disabled="current <= 1" aria-label="Previous"
                    class="flex h-10 min-w-10 items-center justify-center rounded-lg border border-themed px-3 text-sm font-medium text-muted transition hover:text-heading disabled:opacity-40">
                    <x-icon name="chevron-left" :size="16" />
                </button>
                <template x-for="(p, i) in pageList" :key="i">
                    <span>
                        <span x-show="p === '...'" class="px-1 text-muted">…</span>
                        <button x-show="p !== '...'" type="button" @click="page = p"
                            class="flex h-10 min-w-10 items-center justify-center rounded-lg border px-3 text-sm font-medium transition"
                            :class="p === current ? 'border-brand-500 bg-brand-500 text-white' : 'border-themed text-body hover:text-heading'"
                            x-text="p"></button>
                    </span>
                </template>
                <button type="button" @click="page = Math.min(totalPages, current + 1)" :disabled="current >= totalPages" aria-label="Next"
                    class="flex h-10 min-w-10 items-center justify-center rounded-lg border border-themed px-3 text-sm font-medium text-muted transition hover:text-heading disabled:opacity-40">
                    <x-icon name="chevron-right" :size="16" />
                </button>
            </nav>
        </div>

        <x-iv.document-editor-modal />
        <x-iv.payment-modal />
    </div>

    @push('scripts')
        <script>
            const IV_PAGE_SIZE = 10;

            function invoicesPage() {
                return {
                    search: '',
                    status: 'todas',
                    clientId: 'todos',
                    from: '',
                    to: '',
                    page: 1,

                    get counts() {
                        return window.ivHelpers.invoiceStatusCounts(this.$store.iv.invoices);
                    },
                    get rows() {
                        const filtered = window.ivHelpers.filterInvoices(
                            this.$store.iv.invoices,
                            this.$store.iv.clients,
                            {
                                search: this.search,
                                status: this.status,
                                clientId: this.clientId === 'todos' ? 'todos' : Number(this.clientId),
                                from: this.from ? this.from + 'T00:00:00' : undefined,
                                to: this.to ? this.to + 'T23:59:59' : undefined,
                            }
                        );
                        return [...filtered].sort(
                            (a, b) => new Date(b.issuedAt).getTime() - new Date(a.issuedAt).getTime()
                        );
                    },
                    get totalPages() {
                        return window.ivHelpers.pageCount(this.rows.length, IV_PAGE_SIZE);
                    },
                    get current() {
                        return Math.min(this.page, this.totalPages);
                    },
                    get pageRows() {
                        return window.ivHelpers.paginate(this.rows, this.current, IV_PAGE_SIZE);
                    },
                    get pageList() {
                        const out = [];
                        for (let i = 1; i <= this.totalPages; i++) {
                            if (i === 1 || i === this.totalPages || (i >= this.current - 1 && i <= this.current + 1)) {
                                out.push(i);
                            } else if (out[out.length - 1] !== '...') {
                                out.push('...');
                            }
                        }
                        return out;
                    },
                    get summaryPaid() {
                        return window.ivHelpers.round2(
                            this.rows.reduce((sum, inv) => sum + window.ivHelpers.invoicePaid(inv), 0)
                        );
                    },

                    duplicate(id) {
                        const copy = this.$store.iv.duplicateInvoice(id);
                        if (copy) this.$store.ui.notifySuccess(this.$t('invoices.duplicated', { number: copy.number }));
                    },
                    remove(id) {
                        if (!window.confirm(this.$t('invoices.confirmDelete'))) return;
                        this.$store.iv.removeInvoice(id);
                        this.$store.ui.notifySuccess(this.$t('invoices.deleted'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
