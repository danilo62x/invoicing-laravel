@props([
    'invoice' => 'invoice',   // expressão Alpine
    'client' => 'client',     // expressão Alpine
    'company' => '$store.iv.company',
])
{{-- Documento imprimível da fatura. A classe `print-document` é o alvo do
     @media print em resources/css/print.css: no papel sai só este bloco.
     Nada aqui é selecionado por tag — o documento usa <header>/<footer>. --}}
<article class="print-document surface-card rounded-2xl border p-6 shadow-theme-sm md:p-10">
    {{-- Cabeçalho: emitente × número --}}
    <header class="flex flex-col gap-6 border-b border-themed pb-6 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex gap-4">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-lg font-bold text-white"
                x-text="{{ $company }}.logoText"></span>
            <div>
                <h2 class="text-lg font-bold text-heading" x-text="{{ $company }}.name"></h2>
                <p class="text-xs text-muted" x-text="{{ $company }}.legalName"></p>
                <p class="mt-1 text-xs text-muted" x-text="$t('document.taxId') + ': ' + {{ $company }}.taxId"></p>
                <p class="max-w-xs text-xs text-muted" x-text="{{ $company }}.address"></p>
                <p class="text-xs text-muted" x-text="{{ $company }}.email + ' · ' + {{ $company }}.phone"></p>
            </div>
        </div>

        <div class="sm:text-right">
            <p class="text-xs uppercase tracking-wider text-muted" data-i18n="document.invoice" x-text="$t('document.invoice')">Fatura</p>
            <p class="text-title-sm font-bold text-heading" x-text="{{ $invoice }}.number"></p>
            <div class="mt-2 flex sm:justify-end">
                <x-iv.invoice-pill status="ivHelpers.effectiveStatus({{ $invoice }})" />
            </div>
            <dl class="mt-3 space-y-0.5 text-xs text-muted">
                <div class="flex gap-2 sm:justify-end">
                    <dt x-text="$t('document.issuedAt') + ':'">Emissão:</dt>
                    <dd class="font-medium text-body" x-text="$date({{ $invoice }}.issuedAt)"></dd>
                </div>
                <div class="flex gap-2 sm:justify-end">
                    <dt x-text="$t('document.dueAt') + ':'">Vencimento:</dt>
                    <dd class="font-medium text-body" x-text="$date({{ $invoice }}.dueAt)"></dd>
                </div>
            </dl>
        </div>
    </header>

    {{-- Tomador --}}
    <section class="grid gap-6 border-b border-themed py-6 sm:grid-cols-2">
        <div>
            <p class="text-xs uppercase tracking-wider text-muted" data-i18n="document.billTo" x-text="$t('document.billTo')">Cobrar de</p>
            <p class="mt-2 text-base font-semibold text-heading" x-text="{{ $client }} ? {{ $client }}.name : '—'"></p>
            <template x-if="{{ $client }}">
                <div>
                    <p class="text-xs text-muted" x-text="{{ $client }}.legalName"></p>
                    <p class="mt-1 text-xs text-muted" x-text="$t('document.taxId') + ': ' + {{ $client }}.taxId"></p>
                    <p class="max-w-xs text-xs text-muted" x-text="{{ $client }}.address"></p>
                    <p class="text-xs text-muted" x-text="{{ $client }}.email + ' · ' + {{ $client }}.phone"></p>
                </div>
            </template>
        </div>
        <div class="sm:text-right">
            <p class="text-xs uppercase tracking-wider text-muted" data-i18n="document.amountDue" x-text="$t('document.amountDue')">Saldo a pagar</p>
            <p class="mt-2 text-title-sm font-bold text-heading" x-text="$currency(ivHelpers.invoiceBalance({{ $invoice }}))"></p>
            <template x-if="ivHelpers.invoicePaid({{ $invoice }}) > 0 && ivHelpers.invoiceBalance({{ $invoice }}) > 0">
                <p class="mt-1 text-xs text-warning-600 dark:text-warning-500"
                    x-text="$t('document.partialNotice', {
                        paid: $currency(ivHelpers.invoicePaid({{ $invoice }})),
                        total: $currency(ivHelpers.invoiceTotal({{ $invoice }})),
                    })"></p>
            </template>
            <template x-if="ivHelpers.invoiceBalance({{ $invoice }}) === 0 && ivHelpers.invoiceTotal({{ $invoice }}) > 0">
                <p class="mt-1 text-xs text-success-600" data-i18n="document.settled" x-text="$t('document.settled')">Quitada</p>
            </template>
        </div>
    </section>

    {{-- Itens --}}
    <section class="py-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm">
                <thead>
                    <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                        <th class="py-2 pr-4 font-medium" data-i18n="items.description" x-text="$t('items.description')">Descrição</th>
                        <th class="w-20 py-2 pr-4 text-right font-medium" data-i18n="items.quantity" x-text="$t('items.quantity')">Qtd.</th>
                        <th class="w-32 py-2 pr-4 text-right font-medium" data-i18n="items.unitPrice" x-text="$t('items.unitPrice')">Valor unitário</th>
                        <th class="w-20 py-2 pr-4 text-right font-medium" data-i18n="items.taxRate" x-text="$t('items.taxRate')">Imposto</th>
                        <th class="w-36 py-2 text-right font-medium" data-i18n="items.lineTotal" x-text="$t('items.lineTotal')">Total do item</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[color:var(--tx-border)]">
                    <template x-for="(item, index) in {{ $invoice }}.items" :key="index">
                        <tr>
                            <td class="py-3 pr-4 text-body" x-text="item.description"></td>
                            <td class="py-3 pr-4 text-right text-body" x-text="item.quantity"></td>
                            <td class="py-3 pr-4 text-right text-body" x-text="$currency(item.unitPrice)"></td>
                            <td class="py-3 pr-4 text-right text-muted" x-text="item.taxRate + '%'"></td>
                            <td class="py-3 text-right font-medium text-heading" x-text="$currency(ivHelpers.lineTotal(item))"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex justify-end">
            <dl class="w-full max-w-xs space-y-2 text-sm">
                <div class="flex justify-between text-muted">
                    <dt data-i18n="items.subtotal" x-text="$t('items.subtotal')">Subtotal</dt>
                    <dd x-text="$currency(ivHelpers.invoiceSubtotal({{ $invoice }}))"></dd>
                </div>
                <div class="flex justify-between text-muted">
                    <dt data-i18n="items.taxes" x-text="$t('items.taxes')">Impostos</dt>
                    <dd x-text="$currency(ivHelpers.invoiceTax({{ $invoice }}))"></dd>
                </div>
                <template x-if="ivHelpers.invoiceDiscountValue({{ $invoice }}) > 0">
                    <div class="flex justify-between text-muted">
                        <dt x-text="$t('items.discount') + ({{ $invoice }}.discountKind === 'percentual' ? ' (' + {{ $invoice }}.discount + '%)' : '')"></dt>
                        <dd x-text="'−' + $currency(ivHelpers.invoiceDiscountValue({{ $invoice }}))"></dd>
                    </div>
                </template>
                <div class="flex justify-between border-t border-themed pt-2 text-base font-bold text-heading">
                    <dt data-i18n="items.total" x-text="$t('items.total')">Total</dt>
                    <dd x-text="$currency(ivHelpers.invoiceTotal({{ $invoice }}))"></dd>
                </div>
                <template x-if="ivHelpers.invoicePaid({{ $invoice }}) > 0">
                    <div class="flex justify-between text-success-600">
                        <dt data-i18n="document.paid" x-text="$t('document.paid')">Pago</dt>
                        <dd x-text="'−' + $currency(ivHelpers.invoicePaid({{ $invoice }}))"></dd>
                    </div>
                </template>
                <template x-if="ivHelpers.invoicePaid({{ $invoice }}) > 0">
                    <div class="flex justify-between border-t border-themed pt-2 font-semibold text-heading">
                        <dt data-i18n="document.balance" x-text="$t('document.balance')">Saldo</dt>
                        <dd x-text="$currency(ivHelpers.invoiceBalance({{ $invoice }}))"></dd>
                    </div>
                </template>
            </dl>
        </div>
    </section>

    {{-- Condições --}}
    <template x-if="{{ $invoice }}.terms || {{ $invoice }}.notes">
        <footer class="space-y-3 border-t border-themed pt-6 text-xs text-muted">
            <template x-if="{{ $invoice }}.terms">
                <div>
                    <p class="font-semibold text-heading" data-i18n="document.terms" x-text="$t('document.terms')">Condições de pagamento</p>
                    <p class="mt-1" x-text="{{ $invoice }}.terms"></p>
                </div>
            </template>
            <template x-if="{{ $invoice }}.notes">
                <div>
                    <p class="font-semibold text-heading" data-i18n="document.notes" x-text="$t('document.notes')">Observações</p>
                    <p class="mt-1" x-text="{{ $invoice }}.notes"></p>
                </div>
            </template>
            <p class="flex items-center gap-1.5 pt-2">
                <x-icon name="shield-check" :size="13" />
                <span data-i18n="document.legalNote" x-text="$t('document.legalNote')">Documento gerado eletronicamente; não substitui a nota fiscal de serviço.</span>
            </p>
        </footer>
    </template>
</article>
