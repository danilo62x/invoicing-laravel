{{-- Registro de pagamento — total ou parcial. O parcial NÃO muda o status da
     fatura (segue enviada); quem decide isso é `registerPayment` no store.
     Abre com `$dispatch('open-payment', invoiceId)`. --}}
<div x-data="paymentModal()" @open-payment.window="openFor($event.detail)">
    <x-ui.modal show="show && invoice" close="show = false" size="md">
        <x-slot:title><span data-i18n="payments.title" x-text="$t('payments.title')">Registrar pagamento</span></x-slot:title>
        <x-slot:subtitle>
            <span x-text="invoice ? $t('payments.subtitle', { number: invoice.number, total: $currency(ivHelpers.invoiceTotal(invoice)) }) : ''"></span>
        </x-slot:subtitle>

        <template x-if="invoice">
            <div class="space-y-4">
                <div class="rounded-xl border border-themed bg-gray-50 p-4 text-sm dark:bg-gray-900/40">
                    <div class="flex justify-between text-muted">
                        <span data-i18n="document.balance" x-text="$t('document.balance')">Saldo</span>
                        <span class="font-semibold text-heading" x-text="$currency(balance)"></span>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading"
                        data-i18n="payments.amount" x-text="$t('payments.amount')">Valor recebido</label>
                    <input type="number" min="0" :max="balance" step="10" x-model.number="amount"
                        class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    <div class="mt-2 flex flex-wrap gap-2">
                        <template x-for="fraction in [0.25, 0.5, 1]" :key="fraction">
                            <button type="button" @click="amount = ivHelpers.round2(balance * fraction)"
                                class="rounded-lg border border-themed px-2.5 py-1 text-xs font-medium text-muted transition hover:text-brand-600"
                                x-text="fraction === 1 ? $t('payments.full') : (fraction * 100) + '%'"></button>
                        </template>
                    </div>
                    <template x-if="remaining > 0 && value > 0">
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-warning-600 dark:text-warning-500">
                            <x-icon name="info" :size="13" />
                            <span x-text="$t('payments.partialHint', { remaining: $currency(remaining) })"></span>
                        </p>
                    </template>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="payments.date" x-text="$t('payments.date')">Data do recebimento</label>
                        <input type="date" x-model="date"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="payments.method" x-text="$t('payments.method')">Forma de pagamento</label>
                        <select x-model="method"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            <template x-for="m in ivHelpers.PAYMENT_METHODS" :key="m">
                                <option :value="m" x-text="$t('paymentMethods.' + m)"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading"
                        data-i18n="payments.note" x-text="$t('payments.note')">Observação</label>
                    <input x-model="note" :placeholder="$t('payments.notePlaceholder')"
                        class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                </div>
            </div>
        </template>

        <x-slot:footer>
            <button type="button" @click="show = false"
                class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                data-i18n="common.cancel" x-text="$t('common.cancel')">Cancelar</button>
            <button type="button" :disabled="value <= 0" @click="confirm()"
                class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-50"
                data-i18n="payments.confirm" x-text="$t('payments.confirm')">Registrar</button>
        </x-slot:footer>
    </x-ui.modal>
</div>

@once
    @push('scripts')
        <script>
            function paymentModal() {
                return {
                    show: false,
                    invoiceId: null,
                    amount: 0,
                    method: 'pix',
                    date: new Date().toISOString().slice(0, 10),
                    note: '',

                    get invoice() {
                        return this.invoiceId ? this.$store.iv.invoiceById(this.invoiceId) : null;
                    },
                    get balance() {
                        return this.invoice ? window.ivHelpers.invoiceBalance(this.invoice) : 0;
                    },
                    /** Valor efetivo, sempre entre 0 e o saldo em aberto. */
                    get value() {
                        return window.ivHelpers.round2(Math.min(Math.max(this.amount || 0, 0), this.balance));
                    },
                    get remaining() {
                        return window.ivHelpers.round2(this.balance - this.value);
                    },

                    openFor(invoiceId) {
                        this.invoiceId = invoiceId;
                        this.amount = this.balance;
                        this.method = 'pix';
                        this.date = new Date().toISOString().slice(0, 10);
                        this.note = '';
                        this.show = true;
                    },
                    confirm() {
                        if (this.value <= 0 || !this.invoice) return;
                        this.$store.iv.registerPayment(this.invoiceId, {
                            at: new Date(this.date + 'T12:00:00').toISOString(),
                            amount: this.value,
                            method: this.method,
                            note: this.note,
                        });
                        this.$store.ui.notifySuccess(this.$t('payments.registered'));
                        this.show = false;
                    },
                };
            }
        </script>
    @endpush
@endonce
