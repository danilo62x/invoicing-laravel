<x-layout.app :pageTitle="$pageTitle ?? null">
    @php($statuses = ['rascunho', 'enviado', 'aceito', 'recusado', 'expirado'])

    <div x-data="quotesPage()">
        <x-app.page-header title="quotes.title" titleFallback="Orçamentos"
            subtitle="quotes.subtitle" subtitleFallback="Proposta enviada, aceita ou recusada — e a conversão em fatura com um clique."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'quotes.title', 'label' => 'Orçamentos'],
            ]">
            <x-slot:action>
                <button type="button" @click="$store.editor.startQuote($store.iv.company)"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="quotes.new" x-text="$t('quotes.new')">Novo orçamento</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-brand-500 dark:bg-gray-800">
                    <x-icon name="file-text" :size="18" />
                </span>
                <div>
                    <p class="text-xs text-muted" data-i18n="quotes.summaryOpen" x-text="$t('quotes.summaryOpen')">Em negociação</p>
                    <p class="text-base font-semibold text-heading" x-text="openQuotes.length"></p>
                </div>
            </div>
            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-success-600 dark:bg-gray-800">
                    <x-icon name="check-circle" :size="18" />
                </span>
                <div>
                    <p class="text-xs text-muted" data-i18n="quotes.summaryAccepted" x-text="$t('quotes.summaryAccepted')">Aceitos</p>
                    <p class="text-base font-semibold text-heading" x-text="acceptedQuotes.length"></p>
                </div>
            </div>
            <div class="surface-card flex items-center gap-4 rounded-xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-warning-600 dark:bg-gray-800">
                    <x-icon name="dollar" :size="18" />
                </span>
                <div>
                    <p class="text-xs text-muted" data-i18n="quotes.summaryValue" x-text="$t('quotes.summaryValue')">Valor em negociação</p>
                    <p class="text-base font-semibold text-heading" x-text="$currency(negotiationValue)"></p>
                </div>
            </div>
        </div>

        <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
            <div class="relative w-full lg:max-w-xs">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="16" />
                </span>
                <input x-model="search" :placeholder="$t('invoices.searchPlaceholder')"
                    class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body">
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <span class="whitespace-nowrap" data-i18n="common.status" x-text="$t('common.status')">Status</span>
                <select x-model="status" class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                    <option value="todos" x-text="$t('invoices.allStatuses')"></option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" x-text="$t('quoteStatuses.{{ $s }}')"></option>
                    @endforeach
                </select>
            </label>
        </div>

        <template x-if="rows.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="file-text" title="quotes.empty" titleFallback="Nenhum orçamento"
                    description="quotes.emptyDesc" descriptionFallback="Crie a primeira proposta para este período." />
            </div>
        </template>

        <div class="surface-card overflow-hidden rounded-2xl border" x-show="rows.length > 0" x-cloak>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                            <th class="px-5 py-3 font-medium" data-i18n="quotes.number" x-text="$t('quotes.number')">Número</th>
                            <th class="px-5 py-3 font-medium" data-i18n="invoices.client" x-text="$t('invoices.client')">Cliente</th>
                            <th class="px-5 py-3 font-medium" data-i18n="invoices.issuedAt" x-text="$t('invoices.issuedAt')">Emissão</th>
                            <th class="px-5 py-3 font-medium" data-i18n="quotes.validUntil" x-text="$t('quotes.validUntil')">Válido até</th>
                            <th class="px-5 py-3 font-medium" data-i18n="common.status" x-text="$t('common.status')">Status</th>
                            <th class="px-5 py-3 text-right font-medium" data-i18n="items.total" x-text="$t('items.total')">Total</th>
                            <th class="px-5 py-3 text-right font-medium" data-i18n="common.actions" x-text="$t('common.actions')">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        <template x-for="quote in rows" :key="quote.id">
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                                <td class="px-5 py-3">
                                    <button type="button" @click="previewId = quote.id"
                                        class="font-medium text-heading hover:text-brand-600" x-text="quote.number"></button>
                                </td>
                                <td class="px-5 py-3 text-body" x-text="$store.iv.clientName(quote.clientId)"></td>
                                <td class="px-5 py-3 text-muted" x-text="$date(quote.issuedAt)"></td>
                                <td class="px-5 py-3 text-muted" x-text="$date(quote.validUntil)"></td>
                                <td class="px-5 py-3"><x-iv.quote-pill status="quote.status" /></td>
                                <td class="px-5 py-3 text-right font-medium text-heading" x-text="$currency(ivHelpers.invoiceTotal(quote))"></td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" :title="$t('common.details')" @click="previewId = quote.id"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                            <x-icon name="eye" :size="15" />
                                        </button>
                                        <template x-if="quote.status === 'rascunho' || quote.status === 'enviado'">
                                            <button type="button" :title="$t('common.edit')" @click="$store.editor.editQuote(quote)"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                <x-icon name="edit" :size="15" />
                                            </button>
                                        </template>
                                        <template x-if="quote.status === 'enviado'">
                                            <button type="button" :title="$t('quotes.accept')"
                                                @click="$store.iv.acceptQuote(quote.id); $store.ui.notifySuccess($t('quotes.accepted'))"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-success-600">
                                                <x-icon name="check" :size="15" />
                                            </button>
                                        </template>
                                        <template x-if="quote.status === 'enviado'">
                                            <button type="button" :title="$t('quotes.reject')"
                                                @click="$store.iv.rejectQuote(quote.id); $store.ui.notifySuccess($t('quotes.rejected'))"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-error-500">
                                                <x-icon name="x" :size="15" />
                                            </button>
                                        </template>
                                        <template x-if="quote.status !== 'recusado'">
                                            <button type="button" :title="$t('quotes.convert')" @click="convert(quote.id)"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                <x-icon name="receipt" :size="15" />
                                            </button>
                                        </template>
                                        <button type="button" :title="$t('common.delete')" @click="remove(quote.id)"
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

        {{-- Pré-visualização somente leitura --}}
        <x-ui.modal show="preview" close="previewId = null" size="xl">
            <x-slot:title>
                <span x-text="preview ? preview.number + ' · ' + $store.iv.clientName(preview.clientId) : ''"></span>
            </x-slot:title>
            <x-slot:subtitle>
                <span x-text="preview ? $t('quotes.validUntil') + ': ' + $date(preview.validUntil) : ''"></span>
            </x-slot:subtitle>

            <template x-if="preview">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-iv.quote-pill status="preview.status" />
                        <span class="text-xs text-muted" x-text="$t('invoices.issuedAt') + ': ' + $date(preview.issuedAt)"></span>
                    </div>
                    <x-iv.items-editor doc="preview" :readonly="true" />
                    <template x-if="preview.notes">
                        <div class="rounded-xl border border-themed p-4 text-sm text-muted">
                            <p class="font-medium text-heading" data-i18n="document.notes" x-text="$t('document.notes')">Observações</p>
                            <p class="mt-1" x-text="preview.notes"></p>
                        </div>
                    </template>
                </div>
            </template>

            <x-slot:footer>
                <button type="button" @click="previewId = null"
                    class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    data-i18n="common.close" x-text="$t('common.close')">Fechar</button>
                <template x-if="preview && preview.status !== 'recusado'">
                    <button type="button" @click="convert(preview.id); previewId = null"
                        class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                        data-i18n="quotes.convert" x-text="$t('quotes.convert')">Converter em fatura</button>
                </template>
            </x-slot:footer>
        </x-ui.modal>

        <x-iv.document-editor-modal />
    </div>

    @push('scripts')
        <script>
            function quotesPage() {
                return {
                    search: '',
                    status: 'todos',
                    previewId: null,

                    get preview() {
                        return this.previewId ? this.$store.iv.quoteById(this.previewId) : null;
                    },
                    get rows() {
                        const term = this.search.trim().toLowerCase();
                        return this.$store.iv.quotes
                            .filter((q) => {
                                if (this.status !== 'todos' && q.status !== this.status) return false;
                                if (!term) return true;
                                const haystack = `${q.number} ${this.$store.iv.clientName(q.clientId)} ${q.notes}`;
                                return haystack.toLowerCase().includes(term);
                            })
                            .sort((a, b) => new Date(b.issuedAt).getTime() - new Date(a.issuedAt).getTime());
                    },
                    get openQuotes() {
                        return this.$store.iv.quotes.filter((q) => q.status === 'enviado');
                    },
                    get acceptedQuotes() {
                        return this.$store.iv.quotes.filter((q) => q.status === 'aceito');
                    },
                    get negotiationValue() {
                        return window.ivHelpers.round2(
                            this.openQuotes.reduce((sum, q) => sum + window.ivHelpers.invoiceTotal(q), 0)
                        );
                    },

                    convert(id) {
                        const invoice = this.$store.iv.convertQuoteToInvoice(id);
                        if (invoice) this.$store.ui.notifySuccess(this.$t('quotes.converted', { number: invoice.number }));
                    },
                    remove(id) {
                        if (!window.confirm(this.$t('quotes.confirmDelete'))) return;
                        this.$store.iv.removeQuote(id);
                        this.$store.ui.notifySuccess(this.$t('quotes.deleted'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
