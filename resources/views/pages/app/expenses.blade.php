<x-layout.app :pageTitle="$pageTitle ?? null">
    @php($categories = ['software', 'escritorio', 'impostos', 'servicos', 'marketing', 'transporte', 'equipamento', 'pessoal'])
    @php($categoryIcons = [
        'software' => 'layers', 'escritorio' => 'store', 'impostos' => 'percent', 'servicos' => 'briefcase',
        'marketing' => 'zap', 'transporte' => 'truck', 'equipamento' => 'package', 'pessoal' => 'users',
    ])

    <div x-data="expensesPage()">
        <x-app.page-header title="expenses.title" titleFallback="Despesas"
            subtitle="expenses.subtitle" subtitleFallback="Lançamentos por categoria, com comprovante e marcação de dedutível."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'expenses.title', 'label' => 'Despesas'],
            ]">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="expenses.new" x-text="$t('expenses.new')">Nova despesa</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-iv.kpi-card title="expenses.totalPeriod" titleFallback="Total do período"
                value="$currency(total)" icon="banknote" accent="warning" />
            <x-iv.kpi-card title="expenses.deductibleTotal" titleFallback="Dedutível"
                value="$currency(deductible)" icon="shield-check" accent="success" />
            <x-iv.kpi-card title="expenses.nonDeductibleTotal" titleFallback="Não dedutível"
                value="$currency(ivHelpers.round2(total - deductible))" icon="alert-triangle" accent="error" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-4">
            <div class="xl:col-span-3">
                <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
                    <div class="relative w-full lg:max-w-xs">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                            <x-icon name="search" :size="16" />
                        </span>
                        <input x-model="search" :placeholder="$t('common.search')"
                            class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-muted">
                        <span class="whitespace-nowrap" data-i18n="expenses.filterCategory" x-text="$t('expenses.filterCategory')">Categoria</span>
                        <select x-model="category" class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                            <option value="todas" x-text="$t('expenses.allCategories')"></option>
                            @foreach ($categories as $c)
                                <option value="{{ $c }}" x-text="$t('expenseCategories.{{ $c }}')"></option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <template x-if="rows.length === 0">
                    <div class="surface-card rounded-2xl border">
                        <x-ui.empty-state icon="banknote" title="expenses.empty" titleFallback="Nenhuma despesa"
                            description="expenses.emptyDesc" descriptionFallback="Lance a primeira saída do período." />
                    </div>
                </template>

                <div class="surface-card overflow-hidden rounded-2xl border" x-show="rows.length > 0" x-cloak>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[880px] text-sm">
                            <thead>
                                <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                                    <th class="px-5 py-3 font-medium" data-i18n="expenses.date" x-text="$t('expenses.date')">Data</th>
                                    <th class="px-5 py-3 font-medium" data-i18n="expenses.description" x-text="$t('expenses.description')">Descrição</th>
                                    <th class="px-5 py-3 font-medium" data-i18n="expenses.category" x-text="$t('expenses.category')">Categoria</th>
                                    <th class="px-5 py-3 font-medium" data-i18n="expenses.receipt" x-text="$t('expenses.receipt')">Comprovante</th>
                                    <th class="px-5 py-3 text-center font-medium" data-i18n="expenses.deductible" x-text="$t('expenses.deductible')">Dedutível</th>
                                    <th class="px-5 py-3 text-right font-medium" data-i18n="expenses.amount" x-text="$t('expenses.amount')">Valor</th>
                                    <th class="px-5 py-3 text-right font-medium" data-i18n="common.actions" x-text="$t('common.actions')">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[color:var(--tx-border)]">
                                <template x-for="expense in rows" :key="expense.id">
                                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="px-5 py-3 text-muted" x-text="$date(expense.at)"></td>
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-heading" x-text="expense.description"></p>
                                            <p class="text-xs text-muted" x-text="expense.supplier"></p>
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                @foreach ($categoryIcons as $cat => $icon)
                                                    <template x-if="expense.category === '{{ $cat }}'">
                                                        <x-icon name="{{ $icon }}" :size="12" :strokeWidth="2.2" />
                                                    </template>
                                                @endforeach
                                                <span x-text="$t('expenseCategories.' + expense.category)"></span>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-xs text-muted">
                                            <template x-if="expense.receipt">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-icon name="file-text" :size="14" />
                                                    <span x-text="expense.receipt"></span>
                                                </span>
                                            </template>
                                            <template x-if="!expense.receipt">
                                                <span data-i18n="expenses.noReceipt" x-text="$t('expenses.noReceipt')">Sem comprovante</span>
                                            </template>
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="flex justify-center">
                                                <x-ui.switch-toggle size="sm" checked="expense.deductible"
                                                    toggle="$store.iv.toggleDeductible(expense.id)" />
                                            </div>
                                        </td>
                                        <td class="px-5 py-3 text-right font-medium text-heading" x-text="$currency(expense.amount)"></td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button" :title="$t('common.edit')" @click="openEdit(expense)"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-brand-600">
                                                    <x-icon name="edit" :size="15" />
                                                </button>
                                                <button type="button" :title="$t('common.remove')" @click="remove(expense.id)"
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
            </div>

            {{-- Por categoria --}}
            <div class="surface-card h-fit rounded-2xl border p-5 md:p-6">
                <h2 class="text-base font-semibold text-heading" data-i18n="expenses.byCategory" x-text="$t('expenses.byCategory')">Por categoria</h2>
                <template x-if="byCategory.length === 0">
                    <p class="mt-4 text-sm text-muted" data-i18n="common.empty" x-text="$t('common.empty')">Nada por aqui ainda</p>
                </template>
                <ul class="mt-5 space-y-4" x-show="byCategory.length > 0">
                    <template x-for="row in byCategory" :key="row.category">
                        <li>
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate text-body" x-text="$t('expenseCategories.' + row.category)"></span>
                                <span class="shrink-0 font-medium text-heading" x-text="$currency(row.amount)"></span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-full rounded-full bg-warning-500" :style="`width: ${row.share}%`"></div>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        {{-- Cadastro --}}
        <x-ui.modal show="draft" close="draft = null" size="lg">
            <x-slot:title>
                <span x-text="draft && draft.id ? $t('common.edit') : $t('expenses.new')"></span>
            </x-slot:title>

            <template x-if="draft">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="expenses.description" x-text="$t('expenses.description')">Descrição</label>
                        <input x-model="draft.description" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="expenses.date" x-text="$t('expenses.date')">Data</label>
                        <input type="date" x-model="draft.at" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="expenses.amount" x-text="$t('expenses.amount')">Valor</label>
                        <input type="number" min="0" step="10" x-model.number="draft.amount"
                            @input="draft.amount = Math.max(0, Number($event.target.value) || 0)"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="expenses.category" x-text="$t('expenses.category')">Categoria</label>
                        <select x-model="draft.category" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                            @foreach ($categories as $c)
                                <option value="{{ $c }}" x-text="$t('expenseCategories.{{ $c }}')"></option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="expenses.supplier" x-text="$t('expenses.supplier')">Fornecedor</label>
                        <input x-model="draft.supplier" class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" data-i18n="expenses.attach" x-text="$t('expenses.attach')">Nome do arquivo do comprovante</label>
                        <input x-model="draft.receipt" placeholder="nf-1234.pdf"
                            class="h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body focus-ring">
                    </div>
                    <label class="flex items-center gap-3 text-sm text-body sm:col-span-2">
                        <x-ui.switch-toggle checked="draft.deductible" toggle="draft.deductible = !draft.deductible" />
                        <span data-i18n="expenses.deductible" x-text="$t('expenses.deductible')">Dedutível</span>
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
            function expensesPage() {
                return {
                    search: '',
                    category: 'todas',
                    draft: null,

                    get rows() {
                        const term = this.search.trim().toLowerCase();
                        return this.$store.iv.expenses
                            .filter((e) => {
                                if (this.category !== 'todas' && e.category !== this.category) return false;
                                if (!term) return true;
                                return `${e.description} ${e.supplier}`.toLowerCase().includes(term);
                            })
                            .sort((a, b) => new Date(b.at).getTime() - new Date(a.at).getTime());
                    },
                    get total() {
                        return window.ivHelpers.round2(this.rows.reduce((sum, e) => sum + e.amount, 0));
                    },
                    get deductible() {
                        return window.ivHelpers.round2(
                            this.rows.filter((e) => e.deductible).reduce((sum, e) => sum + e.amount, 0)
                        );
                    },
                    get byCategory() {
                        return window.ivHelpers.expensesByCategory(this.rows);
                    },

                    openNew() {
                        this.draft = {
                            id: null,
                            at: new Date().toISOString().slice(0, 10),
                            description: '',
                            category: 'servicos',
                            amount: 0,
                            deductible: true,
                            receipt: '',
                            supplier: '',
                        };
                    },
                    openEdit(expense) {
                        this.draft = { ...expense, at: expense.at.slice(0, 10), receipt: expense.receipt || '' };
                    },
                    save() {
                        if (!this.draft || !this.draft.description.trim()) return;
                        const payload = {
                            at: new Date(this.draft.at + 'T11:00:00').toISOString(),
                            description: this.draft.description,
                            category: this.draft.category,
                            amount: window.ivHelpers.round2(this.draft.amount),
                            deductible: this.draft.deductible,
                            receipt: this.draft.receipt && this.draft.receipt.trim() ? this.draft.receipt.trim() : null,
                            supplier: this.draft.supplier,
                        };
                        if (this.draft.id) {
                            this.$store.iv.updateExpense(this.draft.id, payload);
                            this.$store.ui.notifySuccess(this.$t('expenses.saved'));
                        } else {
                            this.$store.iv.addExpense(payload);
                            this.$store.ui.notifySuccess(this.$t('expenses.created'));
                        }
                        this.draft = null;
                    },
                    remove(id) {
                        if (!window.confirm(this.$t('expenses.confirmDelete'))) return;
                        this.$store.iv.removeExpense(id);
                        this.$store.ui.notifySuccess(this.$t('expenses.deleted'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
