{{-- Modal único de edição de fatura e de orçamento — os dois documentos têm a
     mesma estrutura de itens, então compartilham o rascunho em `$store.editor`
     (espelha components/iv/DocumentEditorModal.tsx). --}}
<div x-data>
    <x-ui.modal show="$store.editor.open && $store.editor.draft" close="$store.editor.discard()" size="xl">
        <x-slot:title>
            <span x-text="$store.editor.draft
                ? (($store.editor.draft.kind === 'fatura')
                    ? ($store.editor.draft.id ? $t('editor.editInvoice') : $t('editor.newInvoice'))
                    : ($store.editor.draft.id ? $t('editor.editQuote') : $t('editor.newQuote')))
                : ''"></span>
        </x-slot:title>
        <x-slot:subtitle>
            <span x-text="$t('editor.subtitle', { total: $currency($store.editor.total) })"></span>
        </x-slot:subtitle>

        <template x-if="$store.editor.draft">
            <div class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="editor.client" x-text="$t('editor.client')">Cliente</label>
                        <select x-model.number="$store.editor.draft.clientId"
                            @change="$store.editor.setClient(Number($event.target.value), $store.iv.clientById(Number($event.target.value)))"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            <option :value="0" x-text="$t('editor.pickClient')"></option>
                            <template x-for="c in $store.iv.clients" :key="c.id">
                                <option :value="c.id" x-text="c.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="editor.issuedAt" x-text="$t('editor.issuedAt')">Data de emissão</label>
                        <input type="date" x-model="$store.editor.draft.issuedAt"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            x-text="$store.editor.draft.kind === 'fatura' ? $t('editor.dueAt') : $t('editor.validUntil')">Vencimento</label>
                        <input type="date" x-model="$store.editor.draft.endAt"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                </div>

                <x-iv.items-editor doc="$store.editor.draft" defaultTaxRate="$store.iv.company.defaultTaxRate" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="editor.notes" x-text="$t('editor.notes')">Observações</label>
                        <textarea rows="3" x-model="$store.editor.draft.notes" :placeholder="$t('editor.notesPlaceholder')"
                            class="w-full rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body focus-ring"></textarea>
                    </div>
                    <template x-if="$store.editor.draft.kind === 'fatura'">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="editor.terms" x-text="$t('editor.terms')">Condições</label>
                            <textarea rows="3" x-model="$store.editor.draft.terms" :placeholder="$t('editor.termsPlaceholder')"
                                class="w-full rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body focus-ring"></textarea>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <x-slot:footer>
            <button type="button" @click="$store.editor.discard()"
                class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                data-i18n="common.cancel" x-text="$t('common.cancel')">Cancelar</button>
            <button type="button" @click="$store.editor.save()"
                class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
        </x-slot:footer>
    </x-ui.modal>
</div>
