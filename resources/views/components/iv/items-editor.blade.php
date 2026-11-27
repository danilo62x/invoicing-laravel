@props([
    'doc' => 'draft',            // expressão Alpine → { items, discount, discountKind }
    'defaultTaxRate' => '0',     // expressão Alpine
    'readonly' => false,
    'withDiscount' => true,
])
{{-- Editor de itens da fatura/orçamento com totais ao vivo — espelha
     components/iv/InvoiceItemsEditor.tsx. Os totais vêm de `window.ivHelpers`
     (port de data/query.ts): a tela nunca faz conta própria. --}}
<div class="space-y-4">
    <div class="overflow-x-auto rounded-xl border border-themed">
        <table class="w-full min-w-[680px] text-sm">
            <thead>
                <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-4 py-3 font-medium" data-i18n="items.description" x-text="$t('items.description')">Descrição</th>
                    <th class="w-24 px-4 py-3 font-medium" data-i18n="items.quantity" x-text="$t('items.quantity')">Qtd.</th>
                    <th class="w-36 px-4 py-3 font-medium" data-i18n="items.unitPrice" x-text="$t('items.unitPrice')">Valor unitário</th>
                    <th class="w-28 px-4 py-3 font-medium" data-i18n="items.taxRate" x-text="$t('items.taxRate')">Imposto</th>
                    <th class="w-36 px-4 py-3 text-right font-medium" data-i18n="items.lineTotal" x-text="$t('items.lineTotal')">Total do item</th>
                    @unless ($readonly)<th class="w-12 px-2 py-3"></th>@endunless
                </tr>
            </thead>
            <tbody class="divide-y divide-[color:var(--tx-border)]">
                <template x-for="(item, index) in {{ $doc }}.items" :key="index">
                    <tr>
                        <td class="px-4 py-2">
                            @if ($readonly)
                                <span class="text-body" x-text="item.description"></span>
                            @else
                                <input x-model="item.description" :placeholder="$t('items.descriptionPlaceholder')"
                                    class="h-9 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            @endif
                        </td>
                        <td class="px-4 py-2">
                            @if ($readonly)
                                <span class="text-body" x-text="item.quantity"></span>
                            @else
                                <input type="number" min="0" step="1" x-model.number="item.quantity"
                                    @input="item.quantity = Math.max(0, Number($event.target.value) || 0)"
                                    class="h-9 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            @endif
                        </td>
                        <td class="px-4 py-2">
                            @if ($readonly)
                                <span class="text-body" x-text="$currency(item.unitPrice)"></span>
                            @else
                                <input type="number" min="0" step="10" x-model.number="item.unitPrice"
                                    @input="item.unitPrice = Math.max(0, Number($event.target.value) || 0)"
                                    class="h-9 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            @endif
                        </td>
                        <td class="px-4 py-2">
                            @if ($readonly)
                                <span class="text-body" x-text="item.taxRate + '%'"></span>
                            @else
                                <div class="relative">
                                    <input type="number" min="0" max="100" step="0.5" x-model.number="item.taxRate"
                                        @input="item.taxRate = Math.min(100, Math.max(0, Number($event.target.value) || 0))"
                                        class="h-9 w-full rounded-lg border border-themed bg-transparent px-3 pr-7 text-sm text-body focus-ring">
                                    <span class="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-xs text-muted">%</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-right font-medium text-heading" x-text="$currency(ivHelpers.lineTotal(item))"></td>
                        @unless ($readonly)
                            <td class="px-2 py-2">
                                <button type="button" :aria-label="$t('common.remove')"
                                    @click="{{ $doc }}.items.splice(index, 1)"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:text-error-500">
                                    <x-icon name="trash" :size="16" />
                                </button>
                            </td>
                        @endunless
                    </tr>
                </template>
                <template x-if="{{ $doc }}.items.length === 0">
                    <tr>
                        <td colspan="{{ $readonly ? 5 : 6 }}" class="px-4 py-6 text-center text-sm text-muted"
                            data-i18n="items.empty" x-text="$t('items.empty')">Nenhum item lançado</td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    @unless ($readonly)
        <button type="button"
            @click="{{ $doc }}.items.push({ description: '', quantity: 1, unitPrice: 0, taxRate: {{ $defaultTaxRate }} })"
            class="inline-flex h-9 items-center gap-2 rounded-lg border border-themed px-3 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
            <x-icon name="plus" :size="16" />
            <span data-i18n="items.add" x-text="$t('items.add')">Adicionar item</span>
        </button>
    @endunless

    <div class="ml-auto w-full max-w-sm space-y-2 rounded-xl border border-themed p-4 text-sm">
        <div class="flex justify-between text-muted">
            <span data-i18n="items.subtotal" x-text="$t('items.subtotal')">Subtotal</span>
            <span x-text="$currency(ivHelpers.invoiceSubtotal({{ $doc }}))"></span>
        </div>
        <div class="flex justify-between text-muted">
            <span data-i18n="items.taxes" x-text="$t('items.taxes')">Impostos</span>
            <span x-text="$currency(ivHelpers.invoiceTax({{ $doc }}))"></span>
        </div>
        @if ($withDiscount)
            <div class="flex items-center justify-between gap-3 text-muted">
                <span data-i18n="items.discount" x-text="$t('items.discount')">Desconto</span>
                @if ($readonly)
                    <span x-text="{{ $doc }}.discountKind === 'percentual'
                        ? {{ $doc }}.discount + '% · ' + $currency(ivHelpers.invoiceDiscountValue({{ $doc }}))
                        : $currency(ivHelpers.invoiceDiscountValue({{ $doc }}))"></span>
                @else
                    <span class="flex items-center gap-2">
                        <input type="number" min="0" :step="{{ $doc }}.discountKind === 'percentual' ? 1 : 10"
                            x-model.number="{{ $doc }}.discount"
                            @input="{{ $doc }}.discount = Math.max(0, Number($event.target.value) || 0)"
                            class="h-8 w-24 rounded-lg border border-themed bg-transparent px-2 text-right text-sm text-body focus-ring">
                        <select x-model="{{ $doc }}.discountKind"
                            class="h-8 rounded-lg border border-themed bg-transparent px-2 text-sm text-body focus-ring">
                            <option value="valor" x-text="$t('items.discountValue')">R$</option>
                            <option value="percentual">%</option>
                        </select>
                    </span>
                @endif
            </div>
            @unless ($readonly)
                <template x-if="{{ $doc }}.discountKind === 'percentual' && ivHelpers.invoiceDiscountValue({{ $doc }}) > 0">
                    <p class="text-right text-xs text-muted" x-text="'−' + $currency(ivHelpers.invoiceDiscountValue({{ $doc }}))"></p>
                </template>
            @endunless
        @endif
        <div class="flex justify-between border-t border-themed pt-2 text-base font-bold text-heading">
            <span data-i18n="items.total" x-text="$t('items.total')">Total</span>
            <span x-text="$currency(ivHelpers.invoiceTotal({{ $doc }}))"></span>
        </div>
    </div>
</div>
