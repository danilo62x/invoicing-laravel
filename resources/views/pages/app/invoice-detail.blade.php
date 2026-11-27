<x-layout.app :pageTitle="$pageTitle ?? null">
    {{-- Documento imprimível: tudo que é navegação (sidebar, header, rodapé,
         toasts, botões e este painel lateral) carrega `no-print`; em papel sobra
         só o `.print-document`, em A4 e sempre no tema claro. --}}
    <div x-data="invoiceDetailPage({{ $invoiceId }})">
        <template x-if="!invoice">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="receipt" title="invoiceDetail.notFound" titleFallback="Fatura não encontrada"
                    description="invoiceDetail.notFoundDesc" descriptionFallback="O documento pode ter sido excluído ou o link está errado.">
                    <x-slot:action>
                        <a href="{{ route('app.invoices') }}"
                            class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                            <x-icon name="arrow-right" :size="16" />
                            <span data-i18n="invoiceDetail.back" x-text="$t('invoiceDetail.back')">Voltar para faturas</span>
                        </a>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        </template>

        <template x-if="invoice">
            <div>
                <div class="no-print">
                    <x-app.page-header titleRaw="invoice.number" titleFallback="{{ $pageTitle }}"
                        subtitleRaw="client ? client.name : ''"
                        :crumbs="[
                            ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                            ['key' => 'invoices.title', 'label' => 'Faturas', 'href' => route('app.invoices')],
                            ['expr' => 'invoice.number', 'label' => $pageTitle],
                        ]">
                        <x-slot:action>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('app.invoices') }}"
                                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-3.5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <x-icon name="chevron-left" :size="16" />
                                    <span data-i18n="common.back" x-text="$t('common.back')">Voltar</span>
                                </a>
                                <button type="button" @click="window.print()"
                                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-3.5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <x-icon name="printer" :size="16" />
                                    <span data-i18n="invoiceDetail.print" x-text="$t('invoiceDetail.print')">Imprimir</span>
                                </button>
                                <template x-if="invoice.status === 'rascunho'">
                                    <button type="button" @click="$store.editor.editInvoice(invoice)"
                                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-3.5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <x-icon name="edit" :size="16" />
                                        <span data-i18n="common.edit" x-text="$t('common.edit')">Editar</span>
                                    </button>
                                </template>
                                <template x-if="invoice.status === 'rascunho'">
                                    <button type="button" @click="$store.iv.sendInvoice(invoice.id); $store.ui.notifySuccess($t('invoices.sent'))"
                                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                                        <x-icon name="mail" :size="16" />
                                        <span data-i18n="invoices.send" x-text="$t('invoices.send')">Enviar</span>
                                    </button>
                                </template>
                                <template x-if="invoice.status === 'enviada'">
                                    <button type="button" @click="$dispatch('open-payment', invoice.id)"
                                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                                        <x-icon name="banknote" :size="16" />
                                        <span data-i18n="invoiceDetail.registerPayment" x-text="$t('invoiceDetail.registerPayment')">Registrar pagamento</span>
                                    </button>
                                </template>
                            </div>
                        </x-slot:action>
                    </x-app.page-header>
                </div>

                <div class="grid gap-6 xl:grid-cols-3">
                    {{-- Documento --}}
                    <div class="xl:col-span-2">
                        <x-iv.invoice-document invoice="invoice" client="client" />
                    </div>

                    {{-- Painel lateral — fora do papel --}}
                    <aside class="no-print space-y-6">
                        <div class="surface-card rounded-2xl border p-5 md:p-6">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="text-base font-semibold text-heading" data-i18n="invoiceDetail.summaryTitle" x-text="$t('invoiceDetail.summaryTitle')">Resumo</h2>
                                <x-iv.invoice-pill status="ivHelpers.effectiveStatus(invoice)" />
                            </div>

                            <dl class="mt-5 space-y-2 text-sm">
                                <div class="flex justify-between text-muted">
                                    <dt data-i18n="items.total" x-text="$t('items.total')">Total</dt>
                                    <dd class="font-medium text-heading" x-text="$currency(ivHelpers.invoiceTotal(invoice))"></dd>
                                </div>
                                <div class="flex justify-between text-muted">
                                    <dt data-i18n="document.paid" x-text="$t('document.paid')">Pago</dt>
                                    <dd class="font-medium text-success-600" x-text="$currency(ivHelpers.invoicePaid(invoice))"></dd>
                                </div>
                                <div class="flex justify-between border-t border-themed pt-2 text-base font-bold text-heading">
                                    <dt data-i18n="document.balance" x-text="$t('document.balance')">Saldo</dt>
                                    <dd x-text="$currency(ivHelpers.invoiceBalance(invoice))"></dd>
                                </div>
                            </dl>

                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-full rounded-full bg-success-500" :style="`width: ${ivHelpers.invoicePaidPercent(invoice)}%`"></div>
                            </div>
                            <p class="mt-2 text-xs text-muted"
                                x-text="$t('invoiceDetail.paidPercent', { count: ivHelpers.invoicePaidPercent(invoice) })"></p>

                            <template x-if="invoice.status === 'enviada'">
                                <p class="mt-4 flex items-center gap-1.5 text-xs"
                                    :class="ivHelpers.isOverdue(invoice) ? 'text-error-500' : 'text-muted'">
                                    <template x-if="ivHelpers.isOverdue(invoice)"><x-icon name="alert-triangle" :size="14" /></template>
                                    <template x-if="!ivHelpers.isOverdue(invoice)"><x-icon name="clock" :size="14" /></template>
                                    <span x-text="ivHelpers.isOverdue(invoice)
                                        ? $t('invoiceDetail.overdueBy', { count: ivHelpers.daysOverdue(invoice) })
                                        : $t('invoiceDetail.dueIn', { count: Math.max(0, ivHelpers.daysUntilDue(invoice)) })"></span>
                                </p>
                            </template>

                            <div class="mt-5 flex flex-wrap gap-2">
                                <template x-if="invoice.status === 'enviada'">
                                    <button type="button" @click="$store.iv.markPaid(invoice.id); $store.ui.notifySuccess($t('invoices.paid'))"
                                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-3.5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <x-icon name="check-circle" :size="16" />
                                        <span data-i18n="invoices.markPaid" x-text="$t('invoices.markPaid')">Marcar como paga</span>
                                    </button>
                                </template>
                                <button type="button" @click="duplicate()"
                                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-3.5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <x-icon name="copy" :size="16" />
                                    <span data-i18n="invoices.duplicate" x-text="$t('invoices.duplicate')">Duplicar</span>
                                </button>
                                <template x-if="invoice.status !== 'cancelada' && invoice.status !== 'paga'">
                                    <button type="button" @click="$store.iv.cancelInvoice(invoice.id); $store.ui.notifySuccess($t('invoices.cancelled'))"
                                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-3.5 text-sm font-medium text-body transition hover:bg-gray-50 hover:text-error-500 dark:hover:bg-gray-800">
                                        <x-icon name="x" :size="16" />
                                        <span data-i18n="invoices.cancelInvoice" x-text="$t('invoices.cancelInvoice')">Cancelar fatura</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Pagamentos --}}
                        <div class="surface-card rounded-2xl border p-5 md:p-6">
                            <h2 class="text-base font-semibold text-heading" data-i18n="payments.history" x-text="$t('payments.history')">Pagamentos</h2>
                            <template x-if="invoice.payments.length === 0">
                                <p class="mt-4 text-sm text-muted" data-i18n="payments.empty" x-text="$t('payments.empty')">Nenhum pagamento registrado</p>
                            </template>
                            <ul class="mt-4 divide-y divide-[color:var(--tx-border)]" x-show="invoice.payments.length > 0">
                                <template x-for="payment in invoice.payments" :key="payment.id">
                                    <li class="flex items-start justify-between gap-3 py-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-heading" x-text="$currency(payment.amount)"></p>
                                            <p class="text-xs text-muted" x-text="$date(payment.at)"></p>
                                            <template x-if="payment.note">
                                                <p class="mt-0.5 text-xs text-muted" x-text="payment.note"></p>
                                            </template>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            <x-iv.method-pill method="payment.method" />
                                            <button type="button" :aria-label="$t('common.remove')"
                                                @click="$store.iv.removePayment(invoice.id, payment.id); $store.ui.notifySuccess($t('payments.removed'))"
                                                class="flex h-7 w-7 items-center justify-center rounded-lg text-muted transition hover:text-error-500">
                                                <x-icon name="trash" :size="14" />
                                            </button>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        {{-- Histórico de status --}}
                        <div class="surface-card rounded-2xl border p-5 md:p-6">
                            <h2 class="text-base font-semibold text-heading" data-i18n="invoiceDetail.historyTitle" x-text="$t('invoiceDetail.historyTitle')">Histórico de status</h2>
                            <ol class="mt-4 space-y-4">
                                <template x-for="(entry, index) in timeline" :key="index">
                                    <li class="flex gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-themed">
                                            <template x-if="entry.icon === 'edit'"><x-icon name="edit" :size="14" ::class="entry.tone" /></template>
                                            <template x-if="entry.icon === 'mail'"><x-icon name="mail" :size="14" ::class="entry.tone" /></template>
                                            <template x-if="entry.icon === 'banknote'"><x-icon name="banknote" :size="14" ::class="entry.tone" /></template>
                                            <template x-if="entry.icon === 'alert-triangle'"><x-icon name="alert-triangle" :size="14" ::class="entry.tone" /></template>
                                            <template x-if="entry.icon === 'check-circle'"><x-icon name="check-circle" :size="14" ::class="entry.tone" /></template>
                                            <template x-if="entry.icon === 'x'"><x-icon name="x" :size="14" ::class="entry.tone" /></template>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-sm text-body" x-text="entry.label"></p>
                                            <p class="text-xs text-muted" x-text="$datetime(entry.at)"></p>
                                        </div>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </aside>
                </div>
            </div>
        </template>

        <x-iv.document-editor-modal />
        <x-iv.payment-modal />
    </div>

    @push('scripts')
        <script>
            function invoiceDetailPage(invoiceId) {
                return {
                    invoiceId,

                    get invoice() {
                        return this.$store.iv.invoiceById(this.invoiceId);
                    },
                    get client() {
                        return this.invoice ? this.$store.iv.clientById(this.invoice.clientId) : null;
                    },
                    get timeline() {
                        const inv = this.invoice;
                        if (!inv) return [];
                        const H = window.ivHelpers;
                        const entries = [
                            { at: inv.issuedAt, icon: 'edit', label: this.$t('invoiceDetail.timeline.created'), tone: 'text-muted' },
                        ];
                        if (inv.status !== 'rascunho') {
                            entries.push({
                                at: inv.issuedAt,
                                icon: 'mail',
                                label: this.$t('invoiceDetail.timeline.sent'),
                                tone: 'text-brand-500',
                            });
                        }
                        for (const payment of inv.payments) {
                            entries.push({
                                at: payment.at,
                                icon: 'banknote',
                                label: this.$t('invoiceDetail.timeline.payment', {
                                    amount: H.formatCurrency(payment.amount),
                                    method: this.$t('paymentMethods.' + payment.method),
                                }),
                                tone: 'text-success-600',
                            });
                        }
                        if (H.isOverdue(inv)) {
                            entries.push({
                                at: inv.dueAt,
                                icon: 'alert-triangle',
                                label: this.$t('invoiceDetail.timeline.overdue'),
                                tone: 'text-error-500',
                            });
                        }
                        if (inv.status === 'paga') {
                            const last = inv.payments[inv.payments.length - 1];
                            entries.push({
                                at: last ? last.at : inv.dueAt,
                                icon: 'check-circle',
                                label: this.$t('invoiceDetail.timeline.paid'),
                                tone: 'text-success-600',
                            });
                        }
                        if (inv.status === 'cancelada') {
                            entries.push({
                                at: inv.dueAt,
                                icon: 'x',
                                label: this.$t('invoiceDetail.timeline.cancelled'),
                                tone: 'text-error-500',
                            });
                        }
                        return entries.sort((a, b) => new Date(a.at).getTime() - new Date(b.at).getTime());
                    },

                    duplicate() {
                        const copy = this.$store.iv.duplicateInvoice(this.invoiceId);
                        if (copy) this.$store.ui.notifySuccess(this.$t('invoices.duplicated', { number: copy.number }));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
