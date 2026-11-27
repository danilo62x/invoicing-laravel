<x-layout.app :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    @php($dreRows = [
        ['key' => 'revenue', 'strong' => false],
        ['key' => 'taxes', 'strong' => false],
        ['key' => 'grossProfit', 'strong' => true],
        ['key' => 'deductible', 'strong' => false],
        ['key' => 'nonDeductible', 'strong' => false],
        ['key' => 'totalExpenses', 'strong' => true],
        ['key' => 'netProfit', 'strong' => true],
    ])

    <div x-data="reportsPage()">
        <x-app.page-header title="reports.title" titleFallback="Relatórios"
            subtitle="reports.subtitle" subtitleFallback="Receita, despesa, resultado e impostos do período escolhido."
            :crumbs="[
                ['key' => 'appNav.dashboard', 'label' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
                ['key' => 'reports.title', 'label' => 'Relatórios'],
            ]">
            <x-slot:action>
                <div class="inline-flex rounded-xl border border-themed p-1">
                    @foreach ([3 => 'reports.last3', 6 => 'reports.last6', 12 => 'reports.last12'] as $option => $labelKey)
                        <button type="button" @click="months = {{ $option }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                            :class="months === {{ $option }} ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'"
                            data-i18n="{{ $labelKey }}" x-text="$t('{{ $labelKey }}')"></button>
                    @endforeach
                </div>
            </x-slot:action>
        </x-app.page-header>

        {{-- Receita por período --}}
        <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
            <h2 class="text-base font-semibold text-heading" data-i18n="reports.revenueByPeriod" x-text="$t('reports.revenueByPeriod')">Receita por período</h2>
            <div class="mt-4" x-ref="areaChart"></div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            {{-- Receita por cliente --}}
            <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                <h2 class="text-base font-semibold text-heading" data-i18n="reports.revenueByClient" x-text="$t('reports.revenueByClient')">Receita por cliente</h2>
                <template x-if="byClient.length === 0">
                    <p class="mt-4 text-sm text-muted" data-i18n="reports.empty" x-text="$t('reports.empty')">Sem dados no período selecionado.</p>
                </template>
                <div class="mt-4 overflow-x-auto" x-show="byClient.length > 0">
                    <table class="w-full min-w-[420px] text-sm">
                        <thead>
                            <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                                <th class="py-2 pr-4 font-medium" data-i18n="common.client" x-text="$t('common.client')">Cliente</th>
                                <th class="w-24 py-2 pr-4 text-right font-medium" data-i18n="reports.share" x-text="$t('reports.share')">Participação</th>
                                <th class="w-36 py-2 text-right font-medium" data-i18n="common.total" x-text="$t('common.total')">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[color:var(--tx-border)]">
                            <template x-for="row in byClient" :key="row.clientId">
                                <tr>
                                    <td class="py-2.5 pr-4 text-body" x-text="row.name"></td>
                                    <td class="py-2.5 pr-4 text-right text-muted" x-text="row.share + '%'"></td>
                                    <td class="py-2.5 text-right font-medium text-heading" x-text="$currency(row.amount)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Despesas por categoria --}}
            <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                <h2 class="text-base font-semibold text-heading" data-i18n="reports.expensesByCategory" x-text="$t('reports.expensesByCategory')">Despesas por categoria</h2>
                <template x-if="byCategory.length === 0">
                    <p class="mt-4 text-sm text-muted" data-i18n="reports.empty" x-text="$t('reports.empty')">Sem dados no período selecionado.</p>
                </template>
                <div class="mt-2" x-ref="donutChart" x-show="byCategory.length > 0"></div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            {{-- Receita por serviço --}}
            <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                <h2 class="text-base font-semibold text-heading" data-i18n="reports.revenueByService" x-text="$t('reports.revenueByService')">Receita por serviço</h2>
                <template x-if="byService.length === 0">
                    <p class="mt-4 text-sm text-muted" data-i18n="reports.empty" x-text="$t('reports.empty')">Sem dados no período selecionado.</p>
                </template>
                <ul class="mt-5 space-y-4" x-show="byService.length > 0">
                    <template x-for="row in byService.slice(0, 8)" :key="row.description">
                        <li>
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate text-body" x-text="row.description"></span>
                                <span class="shrink-0 font-medium text-heading" x-text="$currency(row.amount)"></span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-full rounded-full bg-brand-500" :style="`width: ${row.share}%`"></div>
                            </div>
                            <p class="mt-1 text-xs text-muted"
                                x-text="$t('reports.quantity') + ' ' + $number(row.quantity) + ' · ' + row.share + '%'"></p>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- DRE + impostos --}}
            <div class="space-y-6">
                <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                    <h2 class="text-base font-semibold text-heading" data-i18n="reports.incomeStatement" x-text="$t('reports.incomeStatement')">DRE simplificada</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        @foreach ($dreRows as $row)
                            <div class="flex justify-between gap-3 {{ $row['strong'] ? 'border-t border-themed pt-2 font-semibold text-heading' : 'text-muted' }}">
                                <dt data-i18n="reports.dre.{{ $row['key'] }}" x-text="$t('reports.dre.{{ $row['key'] }}')"></dt>
                                <dd @if (! $row['strong']) :class="dreValue('{{ $row['key'] }}') < 0 ? 'text-error-500' : ''" @endif
                                    x-text="$currency(dreValue('{{ $row['key'] }}'))"></dd>
                            </div>
                        @endforeach
                        <div class="flex justify-between gap-3 border-t border-themed pt-2 text-muted">
                            <dt data-i18n="reports.dre.margin" x-text="$t('reports.dre.margin')">Margem líquida</dt>
                            <dd :class="dre.margin >= 0 ? 'text-success-600' : 'text-error-500'" x-text="dre.margin + '%'"></dd>
                        </div>
                    </dl>
                </div>

                <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                    <h2 class="text-base font-semibold text-heading" data-i18n="reports.taxes" x-text="$t('reports.taxes')">Impostos estimados</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3 text-muted">
                            <dt data-i18n="reports.tax.base" x-text="$t('reports.tax.base')">Base de cálculo</dt>
                            <dd x-text="$currency(taxes.base)"></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-muted">
                            <dt data-i18n="reports.tax.itemTaxes" x-text="$t('reports.tax.itemTaxes')">Impostos destacados nos itens</dt>
                            <dd x-text="$currency(taxes.itemTaxes)"></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-muted">
                            <dt data-i18n="reports.tax.rate" x-text="$t('reports.tax.rate')">Alíquota do Simples</dt>
                            <dd x-text="taxes.simplesRate + '%'"></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-muted">
                            <dt data-i18n="reports.tax.simples" x-text="$t('reports.tax.simples')">Provisão do Simples Nacional</dt>
                            <dd x-text="$currency(taxes.simples)"></dd>
                        </div>
                        <div class="flex justify-between gap-3 border-t border-themed pt-2 text-base font-bold text-heading">
                            <dt data-i18n="reports.tax.total" x-text="$t('reports.tax.total')">Total a provisionar</dt>
                            <dd x-text="$currency(taxes.total)"></dd>
                        </div>
                    </dl>
                    <p class="mt-4 flex items-start gap-2 text-xs text-muted">
                        <x-icon name="info" :size="14" class="mt-0.5 shrink-0" />
                        <span data-i18n="reports.tax.note" x-text="$t('reports.tax.note')"></span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function reportsPage() {
                return {
                    months: 6,
                    areaChart: null,
                    donutChart: null,

                    get range() {
                        const now = new Date();
                        const from = new Date(now.getFullYear(), now.getMonth() - (this.months - 1), 1);
                        return { from: from.toISOString(), to: now.toISOString() };
                    },
                    get series() {
                        return window.ivHelpers.revenueByMonth(
                            this.$store.iv.invoices,
                            this.$store.iv.expenses,
                            this.months,
                            this.$store.ui.lang
                        );
                    },
                    get byClient() {
                        return window.ivHelpers.revenueByClient(
                            this.$store.iv.invoices,
                            this.$store.iv.clients,
                            this.range
                        );
                    },
                    get byService() {
                        return window.ivHelpers.revenueByService(this.$store.iv.invoices, this.range);
                    },
                    get byCategory() {
                        return window.ivHelpers.expensesByCategory(this.$store.iv.expenses, this.range);
                    },
                    get dre() {
                        return window.ivHelpers.simplifiedIncomeStatement(
                            this.$store.iv.invoices,
                            this.$store.iv.expenses,
                            this.range
                        );
                    },
                    get taxes() {
                        return window.ivHelpers.estimatedTaxes(
                            this.$store.iv.invoices,
                            this.range,
                            this.$store.iv.company.defaultTaxRate + 1
                        );
                    },

                    /** Linhas negativas da DRE saem com sinal, como no React. */
                    dreValue(key) {
                        const d = this.dre;
                        switch (key) {
                            case 'revenue': return d.revenue;
                            case 'taxes': return -d.taxes;
                            case 'grossProfit': return d.grossProfit;
                            case 'deductible': return -d.deductibleExpenses;
                            case 'nonDeductible': return -d.nonDeductibleExpenses;
                            case 'totalExpenses': return -d.totalExpenses;
                            case 'netProfit': return d.netProfit;
                            default: return 0;
                        }
                    },

                    chartBase() {
                        const dark = this.$store.ui.darkMode;
                        const fg = dark ? '#98a2b3' : '#667085';
                        const grid = dark ? '#1f2937' : '#e4e7ec';
                        return {
                            chart: { fontFamily: 'Outfit, sans-serif', foreColor: fg, toolbar: { show: false }, zoom: { enabled: false } },
                            grid: { borderColor: grid, strokeDashArray: 4 },
                            tooltip: { theme: dark ? 'dark' : 'light' },
                            dataLabels: { enabled: false },
                        };
                    },

                    areaOptions() {
                        const base = this.chartBase();
                        const series = this.series;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'area', height: 300 },
                            colors: ['#465fff', '#f79009'],
                            stroke: { curve: 'smooth', width: 2 },
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                            legend: { position: 'top', horizontalAlign: 'right', labels: { colors: base.chart.foreColor } },
                            xaxis: { categories: series.map((p) => p.label) },
                            yaxis: { labels: { formatter: (v) => window.ivHelpers.formatCompact(v) } },
                            tooltip: { ...base.tooltip, y: { formatter: (v) => window.ivHelpers.formatCurrency(v) } },
                            series: [
                                { name: this.$t('dashboard.chart.revenue'), data: series.map((p) => p.revenue) },
                                { name: this.$t('dashboard.chart.expenses'), data: series.map((p) => p.expenses) },
                            ],
                        };
                    },

                    donutOptions() {
                        const base = this.chartBase();
                        const rows = this.byCategory;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'donut', height: 300 },
                            colors: ['#465fff', '#12b76a', '#f79009', '#f04438', '#0ba5ec', '#7592ff', '#32d583', '#fdb022'],
                            labels: rows.map((row) => this.$t('expenseCategories.' + row.category)),
                            legend: { position: 'bottom', labels: { colors: base.chart.foreColor } },
                            plotOptions: { pie: { donut: { size: '62%' } } },
                            tooltip: { ...base.tooltip, y: { formatter: (v) => window.ivHelpers.formatCurrency(v) } },
                            series: rows.map((row) => row.amount),
                        };
                    },

                    redraw() {
                        if (this.areaChart) this.areaChart.updateOptions(this.areaOptions());
                        if (this.donutChart) this.donutChart.updateOptions(this.donutOptions());
                    },

                    init() {
                        this.areaChart = new ApexCharts(this.$refs.areaChart, this.areaOptions());
                        this.areaChart.render();
                        this.donutChart = new ApexCharts(this.$refs.donutChart, this.donutOptions());
                        this.donutChart.render();
                        this.$watch('months', () => this.redraw());
                        this.$watch('$store.ui.darkMode', () => this.redraw());
                        this.$watch('$store.ui.lang', () => this.redraw());
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
